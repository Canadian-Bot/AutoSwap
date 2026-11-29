<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

/*
| Background jobs (notification emails, car alerts). Production needs ONE cron entry:
|   * * * * * cd /path/to/autoswap && php artisan schedule:run >> /dev/null 2>&1
| Each minute this drains the queue and exits, so no long-running worker is needed (works on shared hosting).
| If you can run a supervisor, `php artisan queue:work` as a service works too.
*/
Schedule::command('queue:work --queue=default,alerts --stop-when-empty --tries=3 --max-time=55')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();
