<?php

use App\Models\Activity;
use App\Models\RecurringSchedule;
use App\Services\RecurringScheduleService;
use Tests\Feature\Spec021Fixtures;

/**
 * Spec 021, Ticket 2 follow-up: a schedule with a series activity
 * must not also generate meeting Activities, or the same meeting
 * shows twice in the feed (once as a session on the series, once as
 * its own activity). Enoch ruling, Nov 29.
 */
test('generate events skips a schedule with a series activity', function () {
    $activity = Spec021Fixtures::pilotParkActivity();
    $schedule = $activity->recurringSchedule;

    $created = app(RecurringScheduleService::class)->generateEventsFromSchedule($schedule);

    expect($created)->toBeEmpty();
    expect(Activity::where('recurring_schedule_id', $schedule->id)->whereNotNull('recurrence_date')->count())->toBe(0);
    expect($activity->sessions()->count())->toBe(12);
});

test('generate events still runs for a schedule with no series activity', function () {
    $schedule = RecurringSchedule::factory()->create([
        'title' => 'Tuesday Night Chess',
        'frequency' => 'weekly',
        'interval' => 1,
        'days_of_week' => ['tuesday'],
        'start_time' => '18:00:00',
        'end_time' => '20:00:00',
        'generate_weeks_ahead' => 4,
        'last_generated_until' => null,
    ]);

    $created = app(RecurringScheduleService::class)->generateEventsFromSchedule($schedule);

    expect($created->count())->toBeGreaterThan(0);

    foreach ($created as $meeting) {
        expect($meeting->recurring_schedule_id)->toBe($schedule->id);
        expect($meeting->recurrence_date)->not->toBeNull();
    }
});
