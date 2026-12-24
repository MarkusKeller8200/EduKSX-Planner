<?php

namespace Database\Factories;

use App\Models\CalendarArea;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CalendarArea> */
class CalendarAreaFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 99999);

        return ['code' => 'B'.$number, 'name' => 'Eintrag '.$number, 'color' => 'teal'];
    }
}
