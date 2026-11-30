<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\ActivitySession;
use App\Models\RecurringSchedule;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SessionMaterializer
{
    /**
     * How far ahead sessions are materialized (Enoch ruling D-21,
     * plan section 2). The nightly command extends the window.
     */
    public const WINDOW_DAYS = 90;

    /**
     * Fallback length for a session when neither the schedule nor
     * the activity names an end time.
     */
    public const DEFAULT_DURATION_MINUTES = 60;

    public function __construct(
        protected RecurringScheduleService $scheduleService
    ) {}

    /**
     * Materialize sessions for one activity through the given date
     * (default 90 days ahead). Returns only the sessions created by
     * this call; the (activity_id, starts_at) unique index makes the
     * call idempotent.
     *
     * Listings never get sessions (check-in is hosted-only, plan
     * section 1). A meeting activity (recurrence_date set) or an
     * activity with no schedule gets exactly one session from its own
     * start and end times. A series activity materializes one session
     * per occurrence of its recurring schedule.
     */
    public function materialize(Activity $activity, ?Carbon $until = null): Collection
    {
        if ($activity->isListing()) {
            return collect();
        }

        $until = $until ?? now()->addDays(self::WINDOW_DAYS);

        if ($activity->recurrence_date !== null || $activity->recurring_schedule_id === null) {
            $session = $this->ensureSingleSession($activity);

            return $session->wasRecentlyCreated ? collect([$session]) : collect();
        }

        $schedule = $activity->recurringSchedule;

        if (! $schedule) {
            $session = $this->ensureSingleSession($activity);

            return $session->wasRecentlyCreated ? collect([$session]) : collect();
        }

        if (! $schedule->is_active) {
            return collect();
        }

        $from = now()->startOfDay();

        if ($activity->start_time !== null) {
            $activityStart = Carbon::parse($activity->start_time)->startOfDay();

            if ($activityStart->gt($from)) {
                $from = $activityStart;
            }
        }

        $created = collect();

        foreach ($this->scheduleService->calculateOccurrences($schedule, $from, $until) as $date) {
            $times = $this->sessionTimes($schedule, $date);

            $session = ActivitySession::firstOrCreate(
                [
                    'activity_id' => $activity->id,
                    'starts_at' => $times['starts_at'],
                ],
                [
                    'ends_at' => $times['ends_at'],
                    'status' => $this->statusFor($times['ends_at']),
                ]
            );

            if ($session->wasRecentlyCreated) {
                $created->push($session);
            }
        }

        return $created;
    }

    /**
     * The single session for a non-recurring activity, built from
     * the activity's own start and end times. Idempotent on the
     * (activity_id, starts_at) key.
     */
    public function ensureSingleSession(Activity $activity): ActivitySession
    {
        if ($activity->start_time === null) {
            throw new \InvalidArgumentException('Activity has no start time; cannot create a session.');
        }

        return ActivitySession::firstOrCreate(
            [
                'activity_id' => $activity->id,
                'starts_at' => $activity->start_time,
            ],
            [
                'ends_at' => $activity->end_time,
                'status' => $this->statusFor($activity->end_time),
            ]
        );
    }

    /**
     * Regenerate the sessions of every series activity on this
     * schedule after a schedule edit (Enoch ruling: schedule edits
     * regenerate future empty sessions automatically). Sessions with
     * check-ins are never deleted, only cancelled.
     */
    public function regenerateForScheduleEdit(RecurringSchedule $schedule): void
    {
        $series = Activity::where('recurring_schedule_id', $schedule->id)
            ->whereNull('recurrence_date')
            ->get();

        foreach ($series as $activity) {
            $this->regenerateSeriesSessions($activity);
        }
    }

    /**
     * Extend the materialization window for every hosted,
     * non-cancelled activity. Returns the number of sessions created.
     * Called by the nightly sessions:extend command.
     */
    public function extendAll(?Carbon $until = null): int
    {
        $until = $until ?? now()->addDays(self::WINDOW_DAYS);
        $created = 0;

        Activity::hosted()
            ->where('status', '!=', 'cancelled')
            ->chunkById(100, function ($activities) use ($until, &$created) {
                foreach ($activities as $activity) {
                    $created += $this->materialize($activity, $until)->count();
                }
            });

        return $created;
    }

    /**
     * Mark past scheduled sessions completed. A session with no end
     * time never completes on its own; it stays scheduled.
     */
    public function completePastSessions(?Carbon $now = null): int
    {
        $now = $now ?? now();

        return ActivitySession::where('status', ActivitySession::STATUS_SCHEDULED)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', $now)
            ->update(['status' => ActivitySession::STATUS_COMPLETED]);
    }

    /**
     * Cancel every future scheduled session of an activity, for
     * example when the activity itself is cancelled. Sessions with
     * check-ins are cancelled, never deleted, so the record stands.
     */
    public function cancelSessionsFor(Activity $activity): int
    {
        return $activity->sessions()
            ->where('status', ActivitySession::STATUS_SCHEDULED)
            ->where('starts_at', '>', now())
            ->update(['status' => ActivitySession::STATUS_CANCELLED]);
    }

    /**
     * Start and end times for one occurrence. Reuses
     * RecurringScheduleService::occurrenceAttributes so the
     * date-plus-schedule-time rule has one home; a missing end time
     * falls back to a one-hour session.
     */
    protected function sessionTimes(RecurringSchedule $schedule, Carbon $date): array
    {
        $attributes = $this->scheduleService->occurrenceAttributes($schedule, $date);
        $startsAt = $attributes['start_time'];
        $endsAt = $attributes['ends_at'] ?? $startsAt->copy()->addMinutes(self::DEFAULT_DURATION_MINUTES);

        return [
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ];
    }

    protected function statusFor(?Carbon $endsAt): string
    {
        if ($endsAt !== null && $endsAt->isPast()) {
            return ActivitySession::STATUS_COMPLETED;
        }

        return ActivitySession::STATUS_SCHEDULED;
    }

    /**
     * Reconcile one series activity's future sessions with its
     * schedule's new pattern. Sessions on dates the pattern no
     * longer covers are deleted when empty and cancelled when they
     * hold check-ins. Sessions on dates the pattern still covers
     * move to the new pattern times, but only while nobody has
     * checked in; a session people attended keeps its time.
     */
    protected function regenerateSeriesSessions(Activity $activity): void
    {
        $schedule = $activity->recurringSchedule;

        if (! $schedule || ! $schedule->is_active) {
            return;
        }

        $until = now()->addDays(self::WINDOW_DAYS);
        $from = now()->startOfDay();
        $dates = $this->scheduleService->calculateOccurrences($schedule, $from, $until);
        $wanted = collect($dates)->map(fn (Carbon $date) => $date->toDateString())->all();

        $future = $activity->sessions()
            ->where('starts_at', '>', now())
            ->where('status', ActivitySession::STATUS_SCHEDULED)
            ->get();

        foreach ($future as $session) {
            if (! in_array($session->starts_at->toDateString(), $wanted, true)) {
                if ($session->hasCheckIns()) {
                    $session->update(['status' => ActivitySession::STATUS_CANCELLED]);
                } else {
                    $session->delete();
                }

                continue;
            }

            if ($session->hasCheckIns()) {
                continue;
            }

            $times = $this->sessionTimes($schedule, $session->starts_at->copy()->startOfDay());

            if ($this->timesChanged($session, $times)) {
                $session->update([
                    'starts_at' => $times['starts_at'],
                    'ends_at' => $times['ends_at'],
                ]);
            }
        }

        $this->materialize($activity, $until);
    }

    protected function timesChanged(ActivitySession $session, array $times): bool
    {
        if (! $session->starts_at->equalTo($times['starts_at'])) {
            return true;
        }

        if (($session->ends_at === null) !== ($times['ends_at'] === null)) {
            return true;
        }

        if ($session->ends_at !== null && $times['ends_at'] !== null && ! $session->ends_at->equalTo($times['ends_at'])) {
            return true;
        }

        return false;
    }
}
