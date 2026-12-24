<?php

namespace Database\Factories;

use App\Models\SchoolYear;
use App\Planner\HolidayType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SchoolYear> erfundenes Schuljahr 2026/27 */
class SchoolYearFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => '2026/27', 'starts_on' => '2026-08-17', 'ends_on' => '2027-07-16', 'changeover_on' => '2026-08-01',
            'first_semester_ends_on' => '2027-02-05', 'second_semester_starts_on' => '2027-02-08', 'second_trimester_starts_on' => '2026-11-16', 'third_trimester_starts_on' => '2027-03-15',
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (SchoolYear $year): void {
            foreach ([
                ['Herbstferien', 'autumn_holidays', '2026-10-05', '2026-10-16'], ['Weihnachtsferien', 'christmas_holidays', '2026-12-21', '2027-01-01'], ['Sportferien', 'sports_holidays', '2027-02-22', '2027-03-05'],
                ['Frühlingsferien', 'spring_holidays', '2027-04-26', '2027-05-07'], ['Sommerferien', 'summer_holidays', '2027-07-19', '2027-08-20'],
            ] as [$name, $anchor, $from, $until]) {
                $year->holidays()->create(['name' => $name, 'holiday_type' => HolidayType::Holidays, 'anchor' => $anchor, 'valid_from' => $from, 'valid_until' => $until]);
            }
        });
    }
}
