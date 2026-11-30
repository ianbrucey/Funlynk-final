<?php

namespace Database\Factories;

use App\Models\ActivitySession;
use App\Models\CheckIn;
use App\Models\Rsvp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CheckIn>
 */
class CheckInFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'activity_session_id' => ActivitySession::factory(),
            'activity_id' => function (array $attributes) {
                return ActivitySession::find($attributes['activity_session_id'])->activity_id;
            },
            'user_id' => \App\Models\User::factory(),
            'rsvp_id' => null,
            'method' => CheckIn::METHOD_HOST_MANUAL,
            'checked_in_by' => null,
            'checked_in_at' => now(),
        ];
    }

    /**
     * A check-in tied to an attending RSVP on the session's activity.
     */
    public function forRsvp(): static
    {
        return $this->state(function (array $attributes) {
            $session = ActivitySession::find($attributes['activity_session_id']);

            $rsvp = Rsvp::factory()->create([
                'activity_id' => $session->activity_id,
                'status' => 'attending',
            ]);

            return [
                'user_id' => $rsvp->user_id,
                'rsvp_id' => $rsvp->id,
            ];
        });
    }

    /**
     * A guest walk-in: no account and no RSVP, counts only (D-21-4).
     */
    public function guest(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => null,
            'rsvp_id' => null,
        ]);
    }

    public function method(string $method): static
    {
        return $this->state(fn (array $attributes) => [
            'method' => $method,
        ]);
    }
}
