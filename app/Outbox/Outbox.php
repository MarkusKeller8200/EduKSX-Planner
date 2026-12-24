<?php

namespace App\Outbox;

use App\Models\OutboxEvent;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

/**
 * Ereignisse planner.<objekt>.<verb> in die Outbox schreiben (PLN-F-10). Immer innerhalb der Transaktion der Änderung,
 * damit Änderung und Ereignis gemeinsam gelingen oder scheitern. `data` trägt nur IDs und den Tag des Vorkommens;
 * Einzelheiten holen Abnehmer mit ihrem Recht über die API.
 */
final class Outbox
{
    /** @param  array<string, string|null>  $references */
    public static function record(string $type, string $organizationId, string $subjectId, array $references = []): OutboxEvent
    {
        if (! in_array($type, (array) config('eduksx.manifest.events_emitted'), true)) {
            throw new InvalidArgumentException("Unbekannter Ereignistyp «{$type}».");
        }
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Outbox nur innerhalb der Transaktion der Änderung schreiben.');
        }
        $now = now();

        return OutboxEvent::query()->create([
            'organization_id' => $organizationId,
            'type' => $type,
            'subject_id' => $subjectId,
            'payload' => json_encode(['organization_id' => $organizationId] + array_filter($references, fn (?string $v): bool => $v !== null), JSON_THROW_ON_ERROR),
            'occurred_at' => $now,
            'next_attempt_at' => $now,
        ]);
    }
}
