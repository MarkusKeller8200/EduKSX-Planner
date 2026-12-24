<?php

namespace App\Planner;

/** Ferien, freie oder besondere Tage eines Schuljahrs (reine Daten). */
final readonly class HolidayPeriod
{
    /** @param  string|null  $anchor  Ferienanker, z. B. «autumn_holidays»; null = keiner */
    public function __construct(
        public string $name,
        public HolidayType $type,
        public string $from,
        public string $until,
        public ?string $anchor = null,
    ) {}
}
