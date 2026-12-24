<?php

namespace App\Console\Commands;

use App\Models\CalendarEvent;
use App\Models\CalendarSubscription;
use App\Models\OutboxEvent;
use Illuminate\Console\Command;

/** Löscht nach Frist: Papierkorb, beendete Abos und ausgehende Ereignisse (docs/DATENSCHUTZ.md). */
class CleanUp extends Command
{
    protected $signature = 'planner:aufraeumen';

    protected $description = 'Löscht nach Frist: Papierkorb, beendete Abos und ausgehende Ereignisse';

    public function handle(): int
    {
        $limit = now()->subDays((int) config('planner.trash_days'));
        $events = 0;
        CalendarEvent::query()->acrossOrganizations()->onlyTrashed()->where('deleted_at', '<', $limit)->eachById(function (CalendarEvent $event) use (&$events): void {
            $event->forceDelete();
            $events++;
        });
        $subscriptions = CalendarSubscription::query()->acrossOrganizations()->where('revoked_at', '<', $limit)->delete();
        $outbox = OutboxEvent::query()->where('delivered_at', '<', now()->subDays((int) config('outbox.retention_delivered_days')))->delete()
            + OutboxEvent::query()->whereNull('delivered_at')->where('occurred_at', '<', now()->subDays((int) config('outbox.retention_pending_days')))->delete();
        $this->line("Gelöscht: {$events} Termine, {$subscriptions} Abos, {$outbox} Ereignisse.");

        return self::SUCCESS;
    }
}
