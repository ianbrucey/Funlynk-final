<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\ActivitySession;
use App\Models\CheckIn;
use App\Models\Rsvp;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class CheckInService
{
    /**
     * Allowed characters for check-in codes, excluding ambiguous ones.
     */
    private const CODE_CHARS = 'ABCDEFGHJKMNPQRTUVWXY2346789';

    /**
     * Generate unique check-in credentials (code and QR token) for an RSVP.
     *
     * @param  Rsvp  $rsvp  The RSVP to generate credentials for.
     *
     * @throws Exception If a unique code cannot be generated after multiple attempts.
     */
    public function generateCheckInCredentials(Rsvp $rsvp): void
    {
        $code = $this->generateUniqueCode($rsvp->activity_id);
        $qrToken = Str::uuid();

        $rsvp->update([
            'check_in_code' => $code,
            'qr_token' => $qrToken,
        ]);
    }

    /**
     * Validate a QR token against an activity and return the associated RSVP.
     *
     * @param  string  $activityId  The UUID of the activity.
     * @param  string  $qrToken  The QR token to validate.
     * @return Rsvp|null The matching RSVP model with user relationship loaded, or null if not found.
     */
    public function validateQrToken(string $activityId, string $qrToken): ?Rsvp
    {
        return Rsvp::where('activity_id', $activityId)
            ->where('qr_token', $qrToken)
            ->with('user')
            ->first();
    }

    /**
     * Validate a check-in code against an activity and return the associated RSVP.
     *
     * @param  string  $activityId  The UUID of the activity.
     * @param  string  $code  The check-in code to validate (case-insensitive).
     * @return Rsvp|null The matching RSVP model with user relationship loaded, or null if not found.
     */
    public function validateCheckInCode(string $activityId, string $code): ?Rsvp
    {
        return Rsvp::where('activity_id', $activityId)
            ->whereRaw('LOWER(check_in_code) = ?', [strtolower($code)])
            ->with('user')
            ->first();
    }

    /**
     * Perform the check-in for a given RSVP.
     *
     * Spec 021: the check-in is written as a CheckIn record on the
     * RSVP's current or next session. The RSVP check-in columns are
     * read-only after cutover, so this method no longer writes them;
     * it returns the RSVP unchanged apart from a refresh.
     *
     * @param  Rsvp  $rsvp  The RSVP to check in.
     * @param  string  $method  The method of check-in (see CheckIn::METHODS).
     * @param  User|null  $checkedInBy  The user who performed the check-in, if applicable.
     * @return Rsvp The refreshed RSVP model.
     *
     * @throws Exception If the RSVP is already checked in, or the session window is closed.
     */
    public function performCheckIn(Rsvp $rsvp, string $method, ?User $checkedInBy = null): Rsvp
    {
        // Refresh to get latest data and avoid race conditions
        $rsvp->refresh();

        $session = $this->ensureSessionFor($rsvp->activity);

        $this->checkInForSession($session, [
            'user_id' => $rsvp->user_id,
            'rsvp_id' => $rsvp->id,
        ], $method, $checkedInBy);

        return $rsvp->fresh();
    }

    /**
     * Write one check-in record for a session.
     *
     * Identity is ['user_id' => ?string, 'rsvp_id' => ?string]. An
     * RSVP attendee passes both; a signed-in walk-in passes only
     * user_id; a guest passes neither and counts only (D-21-4).
     * When rsvp_id is given, the RSVP is the identity: it must belong
     * to this session's activity, and its user is the attendee.
     *
     * One record per person per session: the unique indexes on
     * check_ins are the final guard, and the pre-check below turns a
     * duplicate into the same exception shape as before.
     *
     * @throws Exception If the session is cancelled, the identity is wrong, the window is closed, or the person already checked in.
     */
    public function checkInForSession(ActivitySession $session, array $identity, string $method, ?User $checkedInBy = null): CheckIn
    {
        if (! in_array($method, CheckIn::METHODS, true)) {
            throw new \InvalidArgumentException("Unknown check-in method: {$method}.");
        }

        if ($session->isCancelled()) {
            throw new Exception('This session has been cancelled.');
        }

        if ($session->activity->isListing()) {
            throw new Exception('Check-in is only available for hosted activities.');
        }

        $userId = $identity['user_id'] ?? null;
        $rsvpId = $identity['rsvp_id'] ?? null;
        $rsvp = null;
        $userName = 'This attendee';

        if ($rsvpId !== null) {
            $rsvp = Rsvp::find($rsvpId);

            if ($rsvp === null) {
                throw new Exception('This RSVP does not exist.');
            }

            if ($rsvp->activity_id !== $session->activity_id) {
                throw new Exception('This RSVP does not belong to this event.');
            }

            if ($userId !== null && $userId !== $rsvp->user_id) {
                throw new Exception('This RSVP does not belong to this user.');
            }

            $userId = $rsvp->user_id;
            $userName = $rsvp->user->name ?? 'This attendee';
        } elseif ($userId !== null) {
            $userName = User::find($userId)?->name ?? 'This attendee';
        }

        if (in_array($method, CheckIn::ATTENDEE_METHODS, true) && ! $session->isInCheckInWindow()) {
            if (now()->lt($session->windowOpensAt())) {
                throw new Exception('Check-in opens 2 hours before the session starts.');
            }

            throw new Exception('The check-in window for this session has closed.');
        }

        if ($userId !== null && CheckIn::forSession($session->id)->where('user_id', $userId)->exists()) {
            throw new Exception($userName.' is already checked in.');
        }

        if ($rsvpId !== null && CheckIn::forSession($session->id)->where('rsvp_id', $rsvpId)->exists()) {
            throw new Exception($userName.' is already checked in.');
        }

        try {
            return CheckIn::create([
                'activity_session_id' => $session->id,
                'activity_id' => $session->activity_id,
                'user_id' => $userId,
                'rsvp_id' => $rsvpId,
                'method' => $method,
                'checked_in_by' => $checkedInBy?->id,
                'checked_in_at' => now(),
            ]);
        } catch (QueryException $e) {
            // A second request that slipped past the pre-check hits the
            // unique index; report it as the same already-checked-in
            // state instead of a raw database error.
            if ($e->getCode() === '23505') {
                throw new Exception($userName.' is already checked in.');
            }

            throw $e;
        }
    }

    /**
     * Whether the given moment (default now) falls inside a session's
     * check-in window: from two hours before start to session end.
     */
    public function isWithinCheckInWindow(ActivitySession $session, ?Carbon $at = null): bool
    {
        return $session->isInCheckInWindow($at);
    }

    /**
     * Resolve the session a check-in belongs to right now: the
     * session whose check-in window is open, else the next upcoming
     * session, else the most recent past session (host late entry;
     * attendee methods are refused there by the window check).
     */
    public function resolveCurrentSession(Activity $activity, ?Carbon $at = null): ?ActivitySession
    {
        $at = $at ?? now();

        $sessions = $activity->sessions()
            ->whereIn('status', [ActivitySession::STATUS_SCHEDULED, ActivitySession::STATUS_COMPLETED])
            ->orderBy('starts_at')
            ->get();

        foreach ($sessions as $session) {
            if ($session->isInCheckInWindow($at)) {
                return $session;
            }
        }

        foreach ($sessions as $session) {
            if ($session->starts_at->gt($at)) {
                return $session;
            }
        }

        return $sessions->last();
    }

    /**
     * Resolve the session for a check-in, materializing sessions
     * first when the activity has none yet.
     *
     * @throws Exception If the activity has no current or upcoming session.
     */
    public function ensureSessionFor(Activity $activity, ?Carbon $at = null): ActivitySession
    {
        $session = $this->resolveCurrentSession($activity, $at);

        if ($session !== null) {
            return $session;
        }

        app(SessionMaterializer::class)->materialize($activity);

        $session = $this->resolveCurrentSession($activity, $at);

        if ($session !== null) {
            return $session;
        }

        throw new Exception('There is no current or upcoming session for this event.');
    }

    /**
     * Attendance counts for one session. Sign-ups are the RSVPs with
     * status attending on the series activity (plan section 2); the
     * checked-in count comes from the check_ins table and includes
     * walk-ins, so pending never goes below zero.
     */
    public function sessionStats(ActivitySession $session): array
    {
        $signups = $session->activity->rsvps()->where('status', 'attending')->count();
        $checkedInCount = $session->checkIns()->count();
        $pendingCount = max(0, $signups - $checkedInCount);
        $checkInPercentage = $signups > 0 ? ($checkedInCount / $signups) * 100 : 0;

        return [
            'activity_session_id' => $session->id,
            'activity_id' => $session->activity_id,
            'starts_at' => $session->starts_at?->toISOString(),
            'ends_at' => $session->ends_at?->toISOString(),
            'status' => $session->status,
            'signups' => $signups,
            'checked_in_count' => $checkedInCount,
            'pending_count' => $pendingCount,
            'check_in_percentage' => round($checkInPercentage, 2),
        ];
    }

    /**
     * Attendance counts for an activity across all its sessions.
     */
    public function activityStats(Activity $activity): array
    {
        $sessions = $activity->sessions()->orderBy('starts_at')->get();

        return [
            'activity_id' => $activity->id,
            'total_sessions' => $sessions->count(),
            'total_signups' => $activity->rsvps()->where('status', 'attending')->count(),
            'total_checked_in' => CheckIn::where('activity_id', $activity->id)->count(),
            'sessions' => $sessions->map(fn (ActivitySession $session) => $this->sessionStats($session))->all(),
        ];
    }

    /**
     * Get check-in statistics for a given activity.
     *
     * Spec 021: counts move from RSVP rows to check-in records.
     * total_rsvps now counts sign-ups (RSVPs with status attending,
     * the plan's sign-up definition) rather than every RSVP row;
     * checked_in_count counts check_ins rows and includes walk-ins.
     *
     * @param  Activity  $activity  The activity to get statistics for.
     * @return array An array containing total_rsvps, checked_in_count, pending_count, and check_in_percentage.
     */
    public function getActivityCheckInStats(Activity $activity): array
    {
        $totalRsvps = $activity->rsvps()->where('status', 'attending')->count();
        $checkedInCount = CheckIn::where('activity_id', $activity->id)->count();
        $pendingCount = max(0, $totalRsvps - $checkedInCount);
        $checkInPercentage = $totalRsvps > 0 ? ($checkedInCount / $totalRsvps) * 100 : 0;

        return [
            'total_rsvps' => $totalRsvps,
            'checked_in_count' => $checkedInCount,
            'pending_count' => $pendingCount,
            'check_in_percentage' => round($checkInPercentage, 2),
        ];
    }

    /**
     * Generate a unique 6-character alphanumeric code for an activity.
     *
     * @param  string  $activityId  The UUID of the activity to ensure code uniqueness within.
     * @return string The unique 6-character code.
     *
     * @throws Exception If a unique code cannot be generated after multiple attempts.
     */
    private function generateUniqueCode(string $activityId): string
    {
        $maxAttempts = 10;
        $chars = self::CODE_CHARS;
        $charsLength = strlen($chars);

        for ($i = 0; $i < $maxAttempts; $i++) {
            $code = '';
            for ($j = 0; $j < 6; $j++) {
                $code .= $chars[random_int(0, $charsLength - 1)];
            }

            $exists = Rsvp::where('activity_id', $activityId)
                ->where('check_in_code', $code)
                ->exists();

            if (! $exists) {
                return $code;
            }
        }

        throw new Exception('Unable to generate a unique check-in code for the activity after multiple attempts.');
    }

    /**
     * Build QR code data payload for encoding.
     *
     * @param  Rsvp  $rsvp  The RSVP to build payload for.
     * @return array The payload array with activity_id, rsvp_id, and token.
     */
    public function buildQrPayload(Rsvp $rsvp): array
    {
        return [
            'activity_id' => $rsvp->activity_id,
            'rsvp_id' => $rsvp->id,
            'token' => $rsvp->qr_token,
        ];
    }
}
