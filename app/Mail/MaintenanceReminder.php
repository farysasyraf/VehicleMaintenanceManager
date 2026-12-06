<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class MaintenanceReminder extends Mailable
{
    use Queueable;

    public function __construct(public User $user, public Collection $alerts) {}

    public function envelope(): Envelope
    {
        $overdue = $this->alerts->where('state', 'overdue')->count();

        return new Envelope(
            subject: $overdue
                ? config('app.name').": {$overdue} service(s) overdue"
                : config('app.name').': services coming up soon',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.reminder');
    }
}
