<?php

use Illuminate\Support\Facades\Schedule;

// Zeitplan in der Zeitzone der Schule (config/app.php); Core ergänzt seine eigenen Läufe.
Schedule::command('planner:ereignisse-zustellen')->everyMinute()->withoutOverlapping(10);
Schedule::command('planner:aufraeumen')->dailyAt('03:10')->withoutOverlapping();
