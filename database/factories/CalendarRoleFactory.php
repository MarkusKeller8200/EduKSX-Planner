<?php

namespace Database\Factories;

use App\Models\CalendarRole;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CalendarRole> */
class CalendarRoleFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 99999);

        return ['code' => 'R'.$number, 'name' => 'Eintrag '.$number, 'color' => 'teal'];
    }
}
