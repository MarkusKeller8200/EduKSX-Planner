<?php

namespace App\Planner;

/**
 * Schuljahre mit Ferien und freien Tagen: Was ist ein Schultag, was ein Arbeitstag? Unveränderlich, ohne Datenbank.
 *
 * - Arbeitstag: Montag bis Freitag ohne Feiertage (Kanton Zürich und Feiertage der Gemeinde); Ferien zählen mit.
 * - Schultag: Arbeitstag innerhalb eines Schuljahrs ohne Ferien und schulfreie Tage.
 */
final class SchoolCalendar
{
    /** @var list<SchoolYearDates> */
    public readonly array $years;

    /** @var array<int, HolidayPeriod> Tag → freier Eintrag */
    private array $free = [];

    /** @var array<int, string> Tag → Feiertag der Gemeinde */
    private array $local = [];

    /** @var array<int, bool> */
    private array $schoolDays = [];

    private int $coveredFrom = PHP_INT_MAX;

    private int $coveredUntil = PHP_INT_MIN;

    /** @param  iterable<SchoolYearDates>  $years */
    public function __construct(iterable $years)
    {
        $list = [...$years];
        usort($list, fn (SchoolYearDates $a, SchoolYearDates $b): int => $a->startsOn <=> $b->startsOn);
        $this->years = $list;
        foreach ($list as $year) {
            $this->coveredFrom = min($this->coveredFrom, Dates::number($year->startsOn));
            $this->coveredUntil = max($this->coveredUntil, Dates::number($year->endsOn));
            foreach ($year->holidays as $holiday) {
                if (! $holiday->type->isFree()) {
                    continue;
                }
                $until = Dates::number($holiday->until);
                for ($day = Dates::number($holiday->from); $day <= $until; $day++) {
                    $this->free[$day] ??= $holiday;
                    if ($holiday->type === HolidayType::PublicHoliday) {
                        $this->local[$day] = $holiday->name;
                    }
                }
                $this->coveredUntil = max($this->coveredUntil, $until);
            }
        }
    }

    public function isWorkday(int $day): bool
    {
        return Dates::weekdayOf($day) <= 5 && ! isset($this->local[$day]) && PublicHolidays::name(Dates::fromNumber($day)) === null;
    }

    public function isSchoolDay(int $day): bool
    {
        return $this->schoolDays[$day] ??= ! isset($this->free[$day]) && $this->inSchoolYear($day) && $this->isWorkday($day);
    }

    /** Liegt der Tag in der Zeit, für die Schuljahre erfasst sind (samt den Ferien dazwischen und danach)? */
    public function covers(int $day): bool
    {
        return $day >= $this->coveredFrom && $day <= $this->coveredUntil;
    }

    /** Warum ist an diesem Tag keine Schule? null = Schultag */
    public function reason(int $day): ?string
    {
        return match (true) {
            $this->isSchoolDay($day) => null,
            isset($this->free[$day]) => $this->free[$day]->name,
            Dates::weekdayOf($day) > 5 => 'Wochenende',
            default => PublicHolidays::name(Dates::fromNumber($day)) ?? 'ausserhalb des Schuljahrs',
        };
    }

    public function countSchoolDays(string $from, string $until): int
    {
        $count = 0;
        $last = Dates::number($until);
        for ($day = Dates::number($from); $day <= $last; $day++) {
            $count += $this->isSchoolDay($day) ? 1 : 0;
        }

        return $count;
    }

    private function inSchoolYear(int $day): bool
    {
        $date = Dates::fromNumber($day);
        foreach ($this->years as $year) {
            if ($date >= $year->startsOn && $date <= $year->endsOn) {
                return true;
            }
        }

        return false;
    }
}
