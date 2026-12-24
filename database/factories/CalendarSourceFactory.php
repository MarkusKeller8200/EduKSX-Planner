<?php

namespace Database\Factories;

use App\Models\CalendarSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CalendarSource> */
class CalendarSourceFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 99999);

        return ['code' => 'Q'.$number, 'name' => 'Eintrag '.$number, 'color' => 'teal'];
    }
}
