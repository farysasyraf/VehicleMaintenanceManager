<?php

namespace App\Console\Commands;

use App\Mail\MaintenanceReminder;
use App\Models\User;
use App\Support\Alerts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendReminders extends Command
{
    protected $signature = 'garage:remind {--dry : Only list what would be sent}';

    protected $description = 'Email each user a digest of overdue and due-soon maintenance and documents';

    public function handle(): int
    {
        foreach (User::all() as $user) {
            $alerts = Alerts::for($user);
            if ($alerts->isEmpty()) {
                continue;
            }

            $this->line("{$user->email}: {$alerts->count()} item(s)");
            foreach ($alerts as $a) {
                $this->line("  [{$a['state']}] {$a['vehicle']->display_name} — {$a['title']}: {$a['detail']}");
            }

            if (! $this->option('dry')) {
                Mail::to($user)->send(new MaintenanceReminder($user, $alerts));
            }
        }

        return self::SUCCESS;
    }
}
