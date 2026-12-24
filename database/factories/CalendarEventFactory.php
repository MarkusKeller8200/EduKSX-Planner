<?php

namespace Database\Factories;

use App\Calendar\EventType;
use App\Models\CalendarArea;
use App\Models\CalendarEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CalendarEvent> */
class CalendarEventFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['event_type' => EventType::Task, 'title' => 'Aufgabe '.fake()->unique()->numberBetween(1, 99999), 'calendar_area_id' => CalendarArea::factory(), 'time_rule' => ['type' => 'date', 'date' => '02-15']];
    }

    /** @param  array<string, int|string>  $rule */
    public function rule(array $rule): static
    {
        return $this->state(['time_rule' => $rule]);
    }
}
