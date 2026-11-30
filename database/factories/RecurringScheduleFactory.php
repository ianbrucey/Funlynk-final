<?php

namespace Database\Factories;

use App\Models\RecurringSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\RecurringSchedule>
 */
class RecurringScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'group_id' => \App\Models\Group::factory(),
            'created_by' => \App\Models\User::factory(),
            'title' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'location_name' => 'Houghton Park',
            'location_coordinates' => null,
            'frequency' => 'weekly',
            'interval' => 1,
            'days_of_week' => ['monday'],
            'day_of_month' => null,
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'duration_minutes' => null,
            'generate_weeks_ahead' => 4,
            'last_generated_until' => null,
            'is_active' => true,
            'paused_at' => null,
        ];
    }

    public function daily(): static
    {
        return $this->state(fn (array $attributes) => [
            'frequency' => 'daily',
            'days_of_week' => [],
        ]);
    }

    public function monthly(): static
    {
        return $this->state(fn (array $attributes) => [
            'frequency' => 'monthly',
            'days_of_week' => [],
            'day_of_month' => 15,
        ]);
    }

    public function paused(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
            'paused_at' => now(),
        ]);
    }
}
