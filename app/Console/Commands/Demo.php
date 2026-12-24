<?php

namespace App\Console\Commands;

use App\Demo\DemoCalendar;
use App\Models\CalendarEvent;
use App\Models\SchoolYear;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class Demo extends Command
{
    protected $signature = 'planner:demo';

    protected $description = 'Füllt eine leere Instanz mit erfundenen Schuljahren und Terminen (nie in der Produktion)';

    public function handle(DemoCalendar $demo): int
    {
        if ($this->laravel->isProduction()) {
            $this->error('In der Produktion gibt es keine Demodaten.');

            return self::FAILURE;
        }
        if (CalendarEvent::withTrashed()->exists() || SchoolYear::query()->exists()) {
            $this->line('Es bestehen schon Termine oder Schuljahre; nichts geändert.');

            return self::SUCCESS;
        }
        DB::transaction(fn () => $demo->install());
        $this->line('Demodaten angelegt: '.CalendarEvent::query()->count().' Termine, '.SchoolYear::query()->count().' Schuljahre (erfunden).');

        return self::SUCCESS;
    }
}
