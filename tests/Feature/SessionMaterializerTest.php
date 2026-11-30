<?php

use App\Models\Activity;
use App\Models\ActivitySession;
use App\Models\User;
use App\Services\CheckInService;
use App\Services\RecurringScheduleService;
use App\Services\SessionMaterializer;
use Carbon\Carbon;
use Tests\Feature\Spec021Fixtures;

beforeEach(function () {
    $this->materializer = app(SessionMaterializer::class);
    $this->host = User::factory()->create();
});

test('materializes one session for a non-recurring activity', function () {
    $startsAt = now()->addDays(3)->setTime(18, 0);
    $endsAt = $startsAt->copy()->addHours(2);

    $activity = Activity::factory()->create([
        'host_id' => $this->host->id,
        'start_time' => $startsAt,
        'end_time' => $endsAt,
    ]);

    // The observer already materialized it at creation.
    expect($activity->sessions()->count())->toBe(1);

    $session = $activity->sessions()->first();
    expect($session->starts_at->equalTo($startsAt))->toBeTrue();
    expect($session->ends_at->equalTo($endsAt))->toBeTrue();
    expect($session->isScheduled())->toBeTrue();

    // And materialize is idempotent.
    expect($this->materializer->materialize($activity)->count())->toBe(0);
});

test('materializes twelve weekly sessions for the pilot park activity', function () {
    $activity = Spec021Fixtures::pilotParkActivity();

    $sessions = $activity->sessions()->orderBy('starts_at')->get();
    expect($sessions)->toHaveCount(12);

    foreach ($sessions as $session) {
        expect($session->starts_at->dayOfWeek)->toBe(Carbon::MONDAY);
        expect($session->starts_at->format('H:i'))->toBe('10:00');
        expect($session->ends_at->format('H:i'))->toBe('11:00');
        expect($session->isScheduled())->toBeTrue();
    }

    // Idempotent: a second materialize over the same range creates nothing.
    expect($this->materializer->materialize($activity, $sessions->last()->starts_at->copy()->endOfDay())->count())->toBe(0);
});

test('does not materialize sessions for listings', function () {
    $activity = Activity::factory()->listing()->create();

    expect($activity->sessions()->count())->toBe(0);
    expect($this->materializer->materialize($activity)->count())->toBe(0);
});

test('schedule edit regenerates future empty sessions and cancels sessions with check-ins', function () {
    $activity = Spec021Fixtures::pilotParkActivity();
    $sessions = $activity->sessions()->orderBy('starts_at')->get();
    expect($sessions)->toHaveCount(12);

    // A walk-in checks into the third session.
    $third = $sessions[2];
    $user = User::factory()->create();
    app(CheckInService::class)->checkInForSession($third, [
        'user_id' => $user->id,
        'rsvp_id' => null,
    ], 'host_manual', $activity->host);

    // Move the pattern from Mondays to Tuesdays.
    $schedule = $activity->recurringSchedule;
    app(RecurringScheduleService::class)->updateSchedule($schedule, ['days_of_week' => ['tuesday']]);

    $after = $activity->fresh()->sessions()->orderBy('starts_at')->get();

    // The Monday with a check-in is cancelled, not deleted, and keeps its record.
    $cancelled = $after->where('status', ActivitySession::STATUS_CANCELLED);
    expect($cancelled)->toHaveCount(1);
    expect($cancelled->first()->id)->toBe($third->id);
    expect($cancelled->first()->checkIns()->count())->toBe(1);

    // The remaining future sessions follow the new Tuesday pattern.
    // The count depends on where the 90-day window falls, so assert
    // the shape, not the number.
    $scheduled = $after->where('status', ActivitySession::STATUS_SCHEDULED);
    expect($scheduled->count())->toBeGreaterThan(0);

    foreach ($scheduled as $session) {
        expect($session->starts_at->dayOfWeek)->toBe(Carbon::TUESDAY);
        expect($session->starts_at->isFuture())->toBeTrue();
    }
});

test('completePastSessions completes past sessions and extendAll is idempotent', function () {
    $activity = Spec021Fixtures::pilotParkActivity();

    $past = ActivitySession::factory()->create([
        'activity_id' => $activity->id,
        'starts_at' => now()->subDays(2)->setTime(10, 0),
        'ends_at' => now()->subDays(2)->setTime(11, 0),
        'status' => ActivitySession::STATUS_SCHEDULED,
    ]);

    expect($this->materializer->completePastSessions())->toBe(1);
    expect($past->fresh()->isCompleted())->toBeTrue();

    // A second extend over the same window creates nothing new.
    $this->materializer->extendAll();
    expect($this->materializer->extendAll())->toBe(0);
});

test('cancelSessionsFor cancels future sessions', function () {
    $activity = Spec021Fixtures::pilotParkActivity();

    expect($this->materializer->cancelSessionsFor($activity))->toBe(12);
    expect($activity->sessions()->where('status', ActivitySession::STATUS_CANCELLED)->count())->toBe(12);
});
