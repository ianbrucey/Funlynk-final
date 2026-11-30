<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Spec 021, Ticket 1: atomic cutover backfill.
     *
     * One session per existing hosted activity, built from the
     * activity's own start and end times. One check_ins row per RSVP
     * with checked_in_at set, with the legacy method and checked_in_by
     * carried over. Runs with the query builder, not Eloquent, so the
     * ActivityObserver does not fire and no model events interfere.
     *
     * Idempotent: every insert is guarded by an existence check, so
     * running up() twice (or running it after the observer already
     * created a session for an activity) changes nothing.
     *
     * The pre-pilot relaxation is still in force (no production users
     * until pilot launch), so this ships as an atomic cutover rather
     * than a dual-write.
     */
    public function up(): void
    {
        $now = now();

        DB::table('activities')
            ->where('kind', 'hosted')
            ->whereNotNull('start_time')
            ->chunkById(100, function ($activities) use ($now) {
                foreach ($activities as $activity) {
                    $exists = DB::table('activity_sessions')
                        ->where('activity_id', $activity->id)
                        ->where('starts_at', $activity->start_time)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    // end_time comes back from the query builder as a
                    // string, so parse it before comparing: a string
                    // compared to a Carbon object would always test
                    // true in PHP 8 and mark every session completed.
                    $endsAt = $activity->end_time !== null ? Carbon::parse($activity->end_time) : null;
                    $status = $endsAt !== null && $endsAt->lt($now) ? 'completed' : 'scheduled';

                    DB::table('activity_sessions')->insert([
                        'id' => (string) Str::uuid(),
                        'activity_id' => $activity->id,
                        'starts_at' => $activity->start_time,
                        'ends_at' => $endsAt,
                        'status' => $status,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            });

        DB::table('rsvps')
            ->whereNotNull('checked_in_at')
            ->chunkById(100, function ($rsvps) use ($now) {
                foreach ($rsvps as $rsvp) {
                    $session = DB::table('activity_sessions')
                        ->where('activity_id', $rsvp->activity_id)
                        ->orderBy('starts_at')
                        ->first();

                    if (! $session) {
                        continue;
                    }

                    $exists = DB::table('check_ins')
                        ->where('activity_session_id', $session->id)
                        ->where('rsvp_id', $rsvp->id)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    DB::table('check_ins')->insert([
                        'id' => (string) Str::uuid(),
                        'activity_session_id' => $session->id,
                        'activity_id' => $rsvp->activity_id,
                        'user_id' => $rsvp->user_id,
                        'rsvp_id' => $rsvp->id,
                        'method' => $this->mapLegacyMethod($rsvp->check_in_method),
                        'checked_in_by' => $rsvp->checked_in_by,
                        'checked_in_at' => $rsvp->checked_in_at,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            });
    }

    /**
     * Reverse the backfill. Backfilled check-in rows are identified
     * exactly: a row whose checked_in_at still equals the linked
     * RSVP's legacy checked_in_at (the legacy column is read-only
     * after cutover, so the equality holds). Sessions created by the
     * backfill match the pattern starts_at = activity start_time and
     * have no check-ins left; they are removed with the rows.
     */
    public function down(): void
    {
        DB::table('check_ins')
            ->whereNotNull('rsvp_id')
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('rsvps')
                    ->whereColumn('rsvps.id', 'check_ins.rsvp_id')
                    ->whereColumn('rsvps.checked_in_at', 'check_ins.checked_in_at');
            })
            ->delete();

        DB::table('activity_sessions')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('check_ins')
                    ->whereColumn('check_ins.activity_session_id', 'activity_sessions.id');
            })
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('activities')
                    ->whereColumn('activities.id', 'activity_sessions.activity_id')
                    ->whereColumn('activities.start_time', 'activity_sessions.starts_at');
            })
            ->delete();
    }

    /**
     * The legacy check_in_method values in the wild are qr_scan, code
     * and host_manual, plus manual_code from the original comment.
     * Anything else (or null) falls back to host_manual: the backfill
     * never invents a method it cannot evidence.
     */
    protected function mapLegacyMethod(?string $method): string
    {
        if ($method === 'manual_code') {
            return 'code';
        }

        if (in_array($method, ['qr_scan', 'code', 'host_manual', 'poster_qr', 'self_tap', 'paper'], true)) {
            return $method;
        }

        return 'host_manual';
    }
};
