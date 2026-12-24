<?php

namespace App\Console\Commands;

use App\Outbox\OutboxDelivery;
use Illuminate\Console\Command;

class DeliverEvents extends Command
{
    protected $signature = 'planner:ereignisse-zustellen';

    protected $description = 'Stellt offene Ereignisse planner.* an die konfigurierte Adresse zu';

    public function handle(OutboxDelivery $delivery): int
    {
        $result = $delivery->run();
        $this->line($result['skipped']
            ? 'Keine Zustellung: PLANNER_EVENTS_TARGET_URL (https) und PLANNER_EVENTS_SIGNING_KEYS sind nicht gesetzt.'
            : "Zugestellt: {$result['delivered']}, später nochmals: {$result['retried']}, fehlgeschlagen: {$result['failed']}.");

        return self::SUCCESS;
    }
}
