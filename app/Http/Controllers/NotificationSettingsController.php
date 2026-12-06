<?php

namespace App\Http\Controllers;

use App\Support\Notifications\PhoneNotifier;
use App\Support\Notifications\PhoneReminders;
use Illuminate\Http\Request;

class NotificationSettingsController extends Controller
{
    public function __construct(private PhoneNotifier $notifier, private PhoneReminders $reminders) {}

    public function edit(Request $request)
    {
        $user = $request->user();

        return view('settings.notifications', [
            'user' => $user,
            'onPhone' => $this->notifier->available(),
            'permission' => $this->notifier->permission(),
            'upcoming' => $user->phone_notifications ? $this->reminders->plan($user)->take(6) : collect(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'phone_notifications' => ['nullable', 'boolean'],
            'notify_time' => ['required', 'date_format:H:i'],
            'notify_services' => ['nullable', 'boolean'],
            'notify_documents' => ['nullable', 'boolean'],
        ], ['notify_time.date_format' => 'Please choose a time like 09:00.']);

        $user = $request->user();
        $turningOn = $request->boolean('phone_notifications') && ! $user->phone_notifications;

        $user->update([
            'phone_notifications' => $request->boolean('phone_notifications'),
            'notify_time' => $data['notify_time'],
            'notify_services' => $request->boolean('notify_services'),
            'notify_documents' => $request->boolean('notify_documents'),
        ]);

        if ($turningOn) {
            // Android 13+ asks the user once; afterwards this does nothing.
            $this->notifier->requestPermission();
        }
        $this->reminders->sync($user->fresh(), force: true);

        return redirect()->route('settings.notifications')->with('ok', match (true) {
            ! $user->phone_notifications => 'Phone notifications are off.',
            ! $this->notifier->available() => 'Saved. Notifications are delivered by the Garage Log phone app.',
            default => 'Saved. Your reminders are scheduled on this phone.',
        });
    }

    /** A notification a few seconds from now, to check everything works. */
    public function test(Request $request)
    {
        if (! $this->notifier->available()) {
            return back()->withErrors(['test' => 'Test notifications only work in the Garage Log phone app.']);
        }
        $this->notifier->requestPermission();
        $this->notifier->schedule('garage-test', 'Garage Log notifications work', 'This is how your service and renewal reminders will appear.', now()->addSeconds(5)->getTimestamp());

        return back()->with('ok', 'A test notification will arrive in about 5 seconds. You can leave the app to see it.');
    }
}
