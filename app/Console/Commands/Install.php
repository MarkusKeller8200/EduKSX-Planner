<?php

namespace App\Console\Commands;

use App\Calendar\CatalogDefaults;
use Illuminate\Console\Command;

/** Nach der ersten Migration und nach jedem Update: ergänzt fehlende Katalogeinträge, ändert keine bestehenden. */
class Install extends Command
{
    protected $signature = 'planner:einrichten';

    protected $description = 'Ergänzt fehlende Katalogeinträge ab Werk';

    public function handle(): int
    {
        CatalogDefaults::install();
        $this->line('Kataloge sind vollständig.');

        return self::SUCCESS;
    }
}
