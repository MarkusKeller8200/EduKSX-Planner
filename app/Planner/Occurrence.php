<?php

namespace App\Planner;

/**
 * Ein Vorkommen eines Termins. `plannedOn` ist der Tag nach der Zeitregel und bleibt auch dann der Schlüssel (z. B. für
 * «erledigt»), wenn die Ferienregel den Termin verschiebt oder sich der Ferienplan ändert.
 */
final readonly class Occurrence
{
    public function __construct(
        public string $plannedOn,
        public string $startsOn,
        public string $endsOn,
        public ?string $note = null,
    ) {}
}
