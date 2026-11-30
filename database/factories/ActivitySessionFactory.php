<?php

namespace Database\Factories;

use App\Models\ActivitySession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ActivitySession>
 */
class ActivitySessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = now()->addDays(fake()->numberBetween(1, 30))->setTime(10, 0);

        return [
            'activity_id' => \App\Models\Activity::factory(),
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'status' => ActivitySession::STATUS_SCHEDULED,
        ];
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ActivitySession::STATUS_CANCELLED,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ActivitySession::STATUS_COMPLETED,
        ]);
    }

    public function past(): static
    {
        return $this->state(function (array $attributes) {
            $startsAt = now()->subDays(2)->setTime(10, 0);

            return [
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addHour(),
                'status' => ActivitySession::STATUS_COMPLETED,
            ];
        });
    }
}
