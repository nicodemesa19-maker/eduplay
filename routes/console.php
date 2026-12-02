<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule daily student encouragement notifications
// Runs twice daily: 9 AM (morning motivation) and 3 PM (afternoon reminder)
Schedule::command('students:send-daily-encouragement')
    ->twiceDaily(9, 15)
    ->timezone('Asia/Manila')
    ->name('daily-student-encouragement')
    ->description('Send encouragement and reminder notifications to students');
