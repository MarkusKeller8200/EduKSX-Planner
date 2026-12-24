<?php

namespace App\Calendar;

/** Stand eines Vorkommens am heutigen Tag. */
enum OccurrenceStatus: string
{
    case Done = 'done';
    case Overdue = 'overdue';
    case Current = 'current';
    case Soon = 'soon';
    case Planned = 'planned';
    case Past = 'past';

    public function label(): string
    {
        return match ($this) {
            self::Done => 'erledigt',
            self::Overdue => 'überfällig',
            self::Current => 'läuft',
            self::Soon => 'demnächst',
            self::Planned => 'geplant',
            self::Past => 'vorbei',
        };
    }

    /** Braucht das Vorkommen noch Aufmerksamkeit? */
    public function isOpen(): bool
    {
        return $this !== self::Done && $this !== self::Past;
    }
}
