<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Katru dienu plkst. 9:00 nosūta atgādinājumus
Schedule::command('subscriptions:send-reminders')->dailyAt('09:00');

// Ik pēc 5 minūtēm nolasa pārsūtītos e-pastus un izveido ieteikumus
Schedule::command('emails:fetch-suggestions')->everyFiveMinutes();