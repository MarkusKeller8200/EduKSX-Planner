<?php

namespace App\Calendar;

/** Art eines Termins (PLN-F-08, F-09). */
enum EventType: string
{
    case Task = 'task';
    case Deadline = 'deadline';
    case Meeting = 'meeting';
    case Convention = 'convention';
    case Occasion = 'occasion';
    case SpecialWeek = 'special_week';

    public function label(): string
    {
        return match ($this) {
            self::Task => 'Aufgabe',
            self::Deadline => 'Frist',
            self::Meeting => 'Sitzung',
            self::Convention => 'Konvent',
            self::Occasion => 'Anlass',
            self::SpecialWeek => 'Spezialwoche',
        };
    }

    /** @return array<string, string> Wert → Bezeichnung */
    public static function options(): array
    {
        return array_column(array_map(fn (self $case): array => [$case->value, $case->label()], self::cases()), 1, 0);
    }
}
