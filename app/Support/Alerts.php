<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Gathers every overdue / due-soon item (schedules + documents) for a user.
 */
class Alerts
{
    /** @var array<int, Collection> */
    private static array $cache = [];

    /**
     * @return Collection<int, array{kind:string,state:string,vehicle:\App\Models\Vehicle,title:string,detail:string,url:string,sort:string}>
     */
    public static function for(User $user): Collection
    {
        if (isset(self::$cache[$user->id])) {
            return self::$cache[$user->id];
        }

        $vehicles = $user->vehicles()->active()
            ->with(['schedules.serviceType', 'documents'])
            ->get();

        $items = collect();

        foreach ($vehicles as $vehicle) {
            foreach ($vehicle->schedules->where('active', true) as $schedule) {
                $status = $schedule->status();
                if (! in_array($status->state, ['overdue', 'due_soon'])) {
                    continue;
                }
                $items->push([
                    'kind' => 'service',
                    'state' => $status->state,
                    'vehicle' => $vehicle,
                    'title' => $schedule->serviceType->name,
                    'detail' => $status->summary(),
                    'url' => route('vehicles.show', $vehicle).'#schedule',
                    'sort' => $status->sortKey(),
                ]);
            }

            foreach ($vehicle->documents as $doc) {
                $state = $doc->status();
                if (! in_array($state, ['overdue', 'due_soon'])) {
                    continue;
                }
                $days = $doc->daysLeft();
                $items->push([
                    'kind' => 'document',
                    'state' => $state,
                    'vehicle' => $vehicle,
                    'title' => $doc->display_title,
                    'detail' => $days < 0
                        ? 'Expired '.ScheduleStatus::humanDays(abs($days)).' ago'
                        : 'Expires in '.ScheduleStatus::humanDays($days).' ('.$doc->expires_on->format('d M Y').')',
                    'url' => route('documents.index', ['vehicle' => $vehicle->id]),
                    'sort' => ($state === 'overdue' ? '0' : '1').str_pad((string) ($days + 100000), 7, '0', STR_PAD_LEFT),
                ]);
            }
        }

        return self::$cache[$user->id] = $items->sortBy('sort')->values();
    }

    public static function flush(): void
    {
        self::$cache = [];
    }
}
