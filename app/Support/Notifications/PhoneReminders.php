<?php

namespace App\Support\Notifications;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Turns a user's service reminders and document expiries into phone
 * notifications, scheduled on the phone at the user's chosen time of day:
 *
 *  - service: "coming up" when it enters the due-soon window, and "due" on
 *    the estimated due date; once overdue, a nudge now and weekly (3 times).
 *  - documents: when the renewal reminder window opens, a week before, on
 *    the expiry day; once expired, a nudge now and a week later.
 *
 * The phone keeps the schedule (and restores it after a restart). It is
 * rebuilt whenever data changes, and at least daily while the app is used.
 */
class PhoneReminders
{
    /** Android allows a few hundred alarms per app; stay well below. */
    public const MAX = 60;

    public function __construct(private PhoneNotifier $notifier) {}

    /**
     * Every reminder, one per item (shown as a preview in settings).
     *
     * @return Collection<int, array{id:string, at:Carbon, title:string, body:string, vehicle:string}>
     */
    public function plan(User $user, ?Carbon $now = null): Collection
    {
        $now = ($now ?? now())->copy();
        [$hour, $minute] = array_map('intval', explode(':', $user->notify_time ?: '09:00') + [1 => 0]);

        $at = fn (Carbon $day) => $day->copy()->setTime($hour, $minute);
        $next = $at($now)->lessThanOrEqualTo($now) ? $at($now->copy()->addDay()) : $at($now);

        $items = collect();
        $vehicleName = '';
        $add = function (string $id, Carbon $when, string $title, string $body) use ($items, $now, &$vehicleName) {
            if ($when->greaterThan($now)) {
                $items->push(['id' => $id, 'at' => $when, 'title' => $title, 'body' => $body, 'vehicle' => $vehicleName]);
            }
        };

        $vehicles = $user->vehicles()->active()->with(['schedules.serviceType', 'documents'])->get();

        foreach ($vehicles as $vehicle) {
            $name = $vehicleName = $vehicle->display_name;

            if ($user->notify_services) {
                foreach ($vehicle->schedules->where('active', true) as $schedule) {
                    $status = $schedule->status();
                    $job = $schedule->serviceType->name;
                    $key = 's'.$schedule->id;

                    if ($status->state === 'overdue') {
                        foreach ([0, 7, 14] as $i => $days) {
                            $add("$key-overdue$i", $next->copy()->addDays($days), "Overdue: $job",
                                "$name: ".$status->summary().'. Log it in Garage Log once it\'s done.');
                        }

                        continue;
                    }

                    $due = $status->effectiveDueDate;
                    if (! $due) {
                        continue; // no date estimate yet (e.g. km-only with no mileage history)
                    }
                    $kmPart = $status->nextDueKm ? ' or at '.number_format($status->nextDueKm).' km' : '';

                    if ($status->state === 'ok') {
                        $add("$key-soon", $at($due->copy()->subDays((int) $schedule->due_soon_days)), "Coming up: $job",
                            "$name: due around ".$due->format('j M').$kmPart.'.');
                    }
                    $add("$key-due", $at($due), "$job is due",
                        "$name: $job is due about now".$kmPart.'. Book it in, or update your mileage if you\'ve driven less.');
                }
            }

            if ($user->notify_documents) {
                foreach ($vehicle->documents as $doc) {
                    if (! $doc->expires_on) {
                        continue;
                    }
                    $title = $doc->display_title;
                    $expires = $doc->expires_on->copy();
                    $key = 'd'.$doc->id;
                    $date = $expires->format('j M Y');

                    if ($expires->lt($now->copy()->startOfDay())) {
                        $add("$key-expired0", $next, "Expired: $title", "$name: $title expired on $date. Renew it as soon as you can.");
                        $add("$key-expired1", $next->copy()->addDays(7), "Expired: $title", "$name: $title expired on $date.");

                        continue;
                    }

                    $remind = max(1, (int) $doc->remind_days_before);
                    $add("$key-remind", $at($expires->copy()->subDays($remind)), "$title expires soon", "$name: $title expires on $date. Time to renew.");
                    if ($remind > 7) {
                        $add("$key-week", $at($expires->copy()->subDays(7)), "$title expires in a week", "$name: $title expires on $date.");
                    }
                    $add("$key-today", $at($expires), "$title expires today", "$name: $title expires today ($date).");
                }
            }
        }

        // If a window has already opened (e.g. "coming up" date passed), nothing is lost:
        // the app's Reminders page shows it, and the "due" notification is still ahead.
        return $items->sortBy(fn ($i) => $i['at']->getTimestamp())->take(self::MAX)->values();
    }

    /**
     * What is actually sent: reminders due at the same moment are combined into
     * one notification, so a morning with several overdue items is one alert,
     * not a pile of them.
     *
     * @return Collection<int, array{id:string, at:Carbon, title:string, body:string}>
     */
    public function notifications(User $user, ?Carbon $now = null): Collection
    {
        return $this->plan($user, $now)
            ->groupBy(fn ($i) => $i['at']->getTimestamp())
            ->map(function (Collection $group) {
                if ($group->count() === 1) {
                    return $group->first();
                }
                $vehicles = $group->pluck('vehicle')->unique();

                return [
                    'id' => 'group-'.$group->first()['at']->getTimestamp(),
                    'at' => $group->first()['at'],
                    'title' => $group->count().' reminders for '.($vehicles->count() === 1 ? $vehicles->first() : 'your vehicles'),
                    'body' => $group->map(fn ($i) => '• '.$i['title'].($vehicles->count() > 1 ? ' — '.$i['vehicle'] : ''))->implode("\n"),
                ];
            })
            ->values();
    }

    /**
     * Replace the phone's scheduled notifications with the current plan.
     * Skips the work when nothing changed since the last sync (checked daily).
     */
    public function sync(User $user, bool $force = false): void
    {
        if (! $this->notifier->available()) {
            return;
        }

        $enabled = $user->phone_notifications && ($user->notify_services || $user->notify_documents);
        $plan = $enabled ? $this->notifications($user) : collect();

        $fingerprint = md5(json_encode($plan->map(fn ($i) => [$i['id'], $i['at']->getTimestamp(), $i['title'], $i['body']])));
        $cacheKey = 'phone-reminders:'.$user->id;
        if (! $force && Cache::get($cacheKey) === $fingerprint) {
            return;
        }

        $this->notifier->cancelAll();
        foreach ($plan as $item) {
            $this->notifier->schedule('garage-'.$item['id'], $item['title'], $item['body'], $item['at']->getTimestamp());
        }

        Cache::put($cacheKey, $fingerprint, now()->addDay());
    }
}
