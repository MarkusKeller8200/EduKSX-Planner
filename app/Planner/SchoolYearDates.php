<?php

namespace App\Planner;

/** Termine eines Schuljahrs für die Berechnung (reine Daten). Fehlende Grenzen sind null. */
final readonly class SchoolYearDates
{
    /** @param  list<HolidayPeriod>  $holidays */
    public function __construct(
        public string $name,
        public string $startsOn,
        public string $endsOn,
        public ?string $changeoverOn = null,
        public ?string $firstSemesterEndsOn = null,
        public ?string $secondSemesterStartsOn = null,
        public ?string $secondTrimesterStartsOn = null,
        public ?string $thirdTrimesterStartsOn = null,
        public array $holidays = [],
    ) {}
}
