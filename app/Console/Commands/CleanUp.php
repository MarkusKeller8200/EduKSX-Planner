<?php

namespace App\Console\Commands;

use App\Auth\AccountErasure;
use App\Data\PlannerTables;
use App\Models\CalendarEvent;
use App\Models\CalendarSubscription;
use App\Models\OutboxEvent;
use App\Models\User;
use EduKSX\Core\Data\DataChanges;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Löscht nach Frist (docs/DATENSCHUTZ.md); das Sicherheitsprotokoll kürzt der Core. */
class CleanUp extends Command
{
    protected $signature = 'planner:aufraeumen';

    protected $description = 'Löscht nach Frist: Papierkorb, gelöschte Konten, beendete Abos, ausgehende Ereignisse und Historie ohne Objekt';

    public function handle(): int
    {
        $limit = now()->subDays((int) config('planner.trash_days'));
        $events = 0;
        CalendarEvent::query()->acrossOrganizations()->onlyTrashed()->where('deleted_at', '<', $limit)->eachById(function (CalendarEvent $event) use (&$events): void {
            $event->forceDelete();
            $events++;
        });
        $accounts = 0;
        User::query()->acrossOrganizations()->onlyTrashed()->where('deleted_at', '<', $limit)->eachById(function (User $user) use (&$accounts): void {
            AccountErasure::erase($user, 'retention');
            $accounts++;
        });
        $subscriptions = CalendarSubscription::query()->acrossOrganizations()->where('revoked_at', '<', $limit)->delete();
        $outbox = OutboxEvent::query()->where('delivered_at', '<', now()->subDays((int) config('outbox.retention_delivered_days')))->delete()
            + OutboxEvent::query()->whereNull('delivered_at')->where('occurred_at', '<', now()->subDays((int) config('outbox.retention_pending_days')))->delete();
        $history = $this->historyWithoutSubject();
        $this->line("Gelöscht: {$events} Termine, {$accounts} Konten, {$subscriptions} Abos, {$outbox} Ereignisse, {$history} Einträge der Historie.");

        return self::SUCCESS;
    }

    /** Die Historie besteht so lange wie ihr Objekt (DB-Standard B9, DB-E15). */
    private function historyWithoutSubject(): int
    {
        $deleted = 0;
        foreach (PlannerTables::withHistory() as $table) {
            $deleted += DB::table(DataChanges::table())->where('subject_type', $table)
                ->whereNotIn('subject_id', fn (Builder $query) => $query->selectRaw('cast(id as text)')->from($table))
                ->delete();
        }

        return $deleted;
    }
}
