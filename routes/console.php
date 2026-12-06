<?php

use Illuminate\Support\Facades\Schedule;

// Daily email digest of overdue / due-soon items.
// Needs the scheduler running: `php artisan schedule:work` (dev) or a cron/Task Scheduler entry
// calling `php artisan schedule:run` every minute. Configure MAIL_* in .env for real emails.
Schedule::command('garage:remind')->dailyAt('08:00');
