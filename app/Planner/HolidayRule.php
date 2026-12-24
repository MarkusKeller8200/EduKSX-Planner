<?php

namespace App\Planner;

/** Ferienregel (PLN-F-03): Was gilt, wenn ein Termin auf einen Tag ohne Schule fällt? Ohne Regel bleibt das Datum. */
enum HolidayRule: string
{
    case Before = 'before';
    case After = 'after';
    case Skip = 'skip';

    public function label(): string
    {
        return match ($this) {
            self::Before => 'auf den letzten Schultag davor',
            self::After => 'auf den ersten Schultag danach',
            self::Skip => 'auslassen',
        };
    }
}
