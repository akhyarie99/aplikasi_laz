<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('app:send-daily-report')
    ->dailyAt('21:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('app:process-scheduled-broadcasts')
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('app:process-donor-broadcasts')
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('app:send-dzikir-hadith-reminder pagi')
    ->dailyAt('05:30')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('app:send-dzikir-hadith-reminder petang')
    ->dailyAt('16:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('app:check-prayer-reminders')
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('app:send-retention-reminders sedekah_subuh')
    ->dailyAt('04:45')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('app:send-retention-reminders friday_kahfi')
    ->weeklyOn(5, '06:15')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('app:send-retention-reminders fasting_sunnah')
    ->days([0, 3])
    ->at('19:30')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
