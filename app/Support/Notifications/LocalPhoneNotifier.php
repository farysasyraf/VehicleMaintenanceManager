<?php

namespace App\Support\Notifications;

use Ikromjon\LocalNotifications\LocalNotifications;

/** Phone notifications through the ikromjon/nativephp-mobile-local-notifications plugin. */
class LocalPhoneNotifier implements PhoneNotifier
{
    public function __construct(private LocalNotifications $native) {}

    public function available(): bool
    {
        return function_exists('nativephp_call');
    }

    public function schedule(string $id, string $title, string $body, int $at): void
    {
        $this->native->schedule([
            'id' => $id,
            'title' => $title,
            'body' => $body,
            'bigText' => $body,
            'at' => $at,
            'sound' => true,
        ]);
    }

    public function cancelAll(): void
    {
        $this->native->cancelAll();
    }

    public function requestPermission(): void
    {
        $this->native->requestPermission();
    }

    public function permission(): ?string
    {
        if (! $this->available()) {
            return null;
        }
        $result = $this->native->checkPermission();
        $status = $result['data']['status'] ?? $result['status'] ?? null;

        return in_array($status, ['granted', 'denied'], true) ? $status : null;
    }
}
