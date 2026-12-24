<?php

namespace App\Calendar;

/** Teilnehmende eines Anlasses, ohne einzelne Personen (Datenminimierung). */
enum ParticipantType: string
{
    case SchoolClass = 'class';
    case Level = 'level';
    case Team = 'team';
    case Guardians = 'guardians';
    case Everyone = 'everyone';

    public function label(): string
    {
        return match ($this) {
            self::SchoolClass => 'Klasse',
            self::Level => 'Stufe',
            self::Team => 'Team',
            self::Guardians => 'Eltern',
            self::Everyone => 'alle',
        };
    }

    /** @return array<string, string> Wert → Bezeichnung */
    public static function options(): array
    {
        return array_column(array_map(fn (self $case): array => [$case->value, $case->label()], self::cases()), 1, 0);
    }
}
