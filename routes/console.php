<?php
use Illuminate\Support\Facades\Schedule;

// ONE cPanel cron drives everything:  * * * * * php /home/USER/planner/artisan schedule:run
Schedule::command('planner:expire-quotations')->hourly();
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping();
Schedule::command('model:prune')->daily();
