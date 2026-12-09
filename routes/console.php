<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('pos:escalate-overdue')->hourly()->withoutOverlapping();
Schedule::command('pos:send-notifications')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('pos:send-reminders')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('pos:backup-database')->dailyAt('02:00')->withoutOverlapping()->onOneServer();
Schedule::command('pos:auto-po')->dailyAt('07:00')->withoutOverlapping()->onOneServer();
Schedule::command('pos:check-expiry')->dailyAt('06:00')->withoutOverlapping();
Schedule::command('pos:archive-data')->dailyAt('04:00')->withoutOverlapping()->onOneServer();
Schedule::command('menu:sync-stock')->dailyAt('05:00')->withoutOverlapping()->onOneServer();
Schedule::command('pos:cloud-backup')->dailyAt('03:00')->withoutOverlapping()->onOneServer();
Schedule::command('sanctum:prune-expired --hours=24')->dailyAt('01:30')->withoutOverlapping()->onOneServer();
Schedule::command('seo:indexnow')->dailyAt('02:45')->withoutOverlapping();
Schedule::command('seo:google-index')->dailyAt('03:00')->withoutOverlapping();
Schedule::command('pos:birthday-rewards')->dailyAt('08:30')->withoutOverlapping();
Schedule::command('pos:update-promos')->hourly()->withoutOverlapping();
Schedule::command('pos:send-daily-report')->dailyAt('07:00')->withoutOverlapping();
Schedule::command('pos:post-recurring-expenses')->monthlyOn(1, '00:30')->withoutOverlapping()->onOneServer();
Schedule::command('pos:generate-payroll')->monthlyOn(1, '01:00')->withoutOverlapping()->onOneServer();
Schedule::command('kds:flag-delayed')->everyFiveMinutes()->withoutOverlapping();
