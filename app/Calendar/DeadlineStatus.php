<?php

namespace App\Calendar;

/** Stand einer Frist aus einem anderen Modul. */
enum DeadlineStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Done = 'done';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'offen',
            self::InProgress => 'in Arbeit',
            self::Done => 'erledigt',
            self::Cancelled => 'abgebrochen',
        };
    }

    /** @return array<string, string> Wert → Bezeichnung */
    public static function options(): array
    {
        return array_column(array_map(fn (self $case): array => [$case->value, $case->label()], self::cases()), 1, 0);
    }
}
