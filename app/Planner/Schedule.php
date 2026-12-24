<?php

namespace App\Planner;

/** Wann ein Termin stattfindet: Zeitregel mit Einschränkung auf Jahre und Ferienregel (reine Daten). */
final readonly class Schedule
{
    public function __construct(
        public TimeRule $rule,
        public ?int $onlyYear = null,
        public ?int $everyYears = null,
        public ?int $cycleStart = null,
        public ?HolidayRule $holidayRule = null,
    ) {}

    public function describe(): string
    {
        return $this->rule->describe($this->onlyYear, $this->everyYears, $this->cycleStart);
    }

    /** Massgebend ist das Kalenderjahr des geplanten Tages. */
    public function includesYear(int $year): bool
    {
        if ($this->onlyYear !== null && $year !== $this->onlyYear) {
            return false;
        }
        if ($this->everyYears === null || $this->everyYears < 2) {
            return true;
        }
        $start = $this->cycleStart ?? $year;

        return $year >= $start && ($year - $start) % $this->everyYears === 0;
    }
}
