<?php

namespace App\Support\Notifications;

/**
 * The phone's notification system, as the app needs it. Implemented by
 * LocalPhoneNotifier (NativePHP plugin) and faked in tests.
 */
interface PhoneNotifier
{
    /** True when running inside the phone app (the native bridge exists). */
    public function available(): bool;

    /** Schedule a notification for a Unix timestamp. */
    public function schedule(string $id, string $title, string $body, int $at): void;

    public function cancelAll(): void;

    /** Ask Android for permission to post notifications (shows the system prompt). */
    public function requestPermission(): void;

    /** 'granted', 'denied', or null when unknown / not on a phone. */
    public function permission(): ?string;
}
