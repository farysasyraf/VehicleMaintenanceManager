<?php

namespace App\Http\Middleware;

use App\Support\Alerts;
use App\Support\Notifications\PhoneNotifier;
use App\Support\Notifications\PhoneReminders;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the phone's scheduled reminder notifications in step with the data:
 * after anything is saved, and every few hours while the app is in use
 * (so "overdue" nudges and mileage-based estimates roll forward).
 *
 * Also clears per-request caches: the phone app keeps PHP running between
 * page loads, so static caches would otherwise show stale reminders.
 */
class SyncPhoneReminders
{
    private const RECHECK_HOURS = 6;

    public function __construct(private PhoneNotifier $notifier, private PhoneReminders $reminders) {}

    public function handle(Request $request, Closure $next): Response
    {
        Alerts::flush();

        $response = $next($request);

        $user = $request->user();
        if (! $user || ! $this->notifier->available() || $response->isServerError()) {
            return $response;
        }

        $changed = ! $request->isMethodSafe();
        $checkKey = 'phone-reminders-checked:'.$user->id;
        if ($changed || ! Cache::has($checkKey)) {
            Alerts::flush();
            $this->reminders->sync($user->fresh());
            Cache::put($checkKey, true, now()->addHours(self::RECHECK_HOURS));
        }

        return $response;
    }
}
