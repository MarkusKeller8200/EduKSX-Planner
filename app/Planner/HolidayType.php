<?php

namespace App\Planner;

/** Art eines Eintrags im Ferienplan. */
enum HolidayType: string
{
    case Holidays = 'holidays';
    case PublicHoliday = 'public_holiday';
    case BridgeDay = 'bridge_day';
    case TrainingDay = 'training_day';
    case DayOff = 'day_off';
    case SpecialDay = 'special_day';

    public function label(): string
    {
        return match ($this) {
            self::Holidays => 'Ferien',
            self::PublicHoliday => 'Feiertag der Gemeinde',
            self::BridgeDay => 'Brückentag',
            self::TrainingDay => 'Weiterbildung (schulfrei)',
            self::DayOff => 'schulfrei',
            self::SpecialDay => 'besonderer Tag mit Unterricht',
        };
    }

    /** Fällt der Unterricht aus? */
    public function isFree(): bool
    {
        return $this !== self::SpecialDay;
    }
}
