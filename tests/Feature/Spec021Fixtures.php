<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Group;
use App\Models\RecurringSchedule;
use App\Models\Rsvp;
use App\Models\User;
use App\Services\CheckInService;
use App\Services\SessionMaterializer;
use Carbon\Carbon;

/**
 * Named fixtures from the Spec 021 plan, section 4. Shared by the
 * Ticket 1 and 2 tests; the later tickets (poster QR, self check-in,
 * paper entry, dashboards) reuse the same names.
 */
final class Spec021Fixtures
{
    /**
     * A partner group activity at one pilot park, recurring weekly,
     * with 12 sessions materialized. Mondays 10:00 to 11:00, starting
     * next Monday, so the session count is deterministic no matter
     * which day the test runs.
     */
    public static function pilotParkActivity(array $overrides = []): Activity
    {
        $host = User::factory()->create();

        $group = Group::factory()->create([
            'created_by' => $host->id,
            'name' => 'Houghton Park Partners',
        ]);

        $schedule = RecurringSchedule::factory()->create([
            'group_id' => $group->id,
            'created_by' => $host->id,
            'title' => 'Saturday Morning Yoga',
            'location_name' => 'Houghton Park',
            'frequency' => 'weekly',
            'interval' => 1,
            'days_of_week' => ['monday'],
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
        ]);

        $firstMonday = now()->next(Carbon::MONDAY)->setTime(10, 0);

        // Create without events so the observer does not materialize
        // a 90-day window; the fixture materializes exactly 12.
        $activity = Activity::withoutEvents(fn () => Activity::factory()->create(array_merge([
            'host_id' => $host->id,
            'group_id' => $group->id,
            'recurring_schedule_id' => $schedule->id,
            'recurrence_date' => null,
            'title' => 'Saturday Morning Yoga',
            'location_name' => 'Houghton Park',
            'start_time' => $firstMonday,
            'end_time' => $firstMonday->copy()->addHour(),
            'status' => 'published',
        ], $overrides)));

        app(SessionMaterializer::class)->materialize($activity, $firstMonday->copy()->addWeeks(11)->endOfDay());

        return $activity->fresh();
    }

    /**
     * A signed-in user with an attending RSVP and generated
     * credentials on the given activity.
     */
    public static function rsvpAttendee(Activity $activity, ?User $user = null): Rsvp
    {
        $user = $user ?? User::factory()->create();

        $rsvp = Rsvp::factory()->create([
            'activity_id' => $activity->id,
            'user_id' => $user->id,
            'status' => 'attending',
        ]);

        app(CheckInService::class)->generateCheckInCredentials($rsvp);

        return $rsvp->fresh();
    }

    /**
     * A signed-in user with no RSVP.
     */
    public static function walkInSignedIn(): User
    {
        return User::factory()->create();
    }

    /**
     * A guest walk-in: no account and no RSVP, counts only.
     */
    public static function walkInGuestIdentity(): array
    {
        return [
            'user_id' => null,
            'rsvp_id' => null,
        ];
    }
}
