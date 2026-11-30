<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\ActivitySession;
use App\Models\CheckIn;
use App\Models\Rsvp;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RsvpService
{
    public function __construct(
        protected CapacityService $capacityService
    ) {}

    /**
     * Create an RSVP for a user to an activity.
     */
    public function createRsvp(Activity $activity, User $user, array $data = []): Rsvp
    {
        // Spec 019 (C-11): listings never accept RSVPs.
        if (! $user->can('rsvp', $activity)) {
            throw new \Illuminate\Auth\Access\AuthorizationException('RSVPs are not available for this event.');
        }

        // Validate activity is accepting RSVPs
        if (! in_array($activity->status, ['published', 'active'])) {
            throw new \Exception('This activity is not accepting RSVPs.');
        }

        // Use capacity service to reserve spot
        return $this->capacityService->reserve($activity, $user, $data);
    }

    /**
     * Update an existing RSVP.
     */
    public function updateRsvp(Rsvp $rsvp, array $data): Rsvp
    {
        return DB::transaction(function () use ($rsvp, $data) {
            $activity = Activity::where('id', $rsvp->activity_id)->lockForUpdate()->first();

            $oldStatus = $rsvp->status;
            $newStatus = $data['status'] ?? $oldStatus;

            // Handle status changes that affect capacity
            if ($oldStatus !== $newStatus) {
                if ($oldStatus === 'attending' && $newStatus !== 'attending') {
                    $activity->decrement('current_attendees');
                    $this->capacityService->promoteFromWaitlist($activity);
                } elseif ($oldStatus !== 'attending' && $newStatus === 'attending') {
                    if ($activity->max_attendees && $activity->current_attendees >= $activity->max_attendees) {
                        throw new \Exception('Activity is full. Cannot change status to attending.');
                    }
                    $activity->increment('current_attendees');
                }
            }

            $rsvp->update($data);

            return $rsvp->fresh();
        });
    }

    /**
     * Cancel an RSVP.
     */
    public function cancelRsvp(Rsvp $rsvp): bool
    {
        return $this->capacityService->cancelRsvp($rsvp);
    }

    /**
     * Mark a user as attended.
     *
     * Spec 021: attendance lives on the check_ins table now, and the
     * RSVP check-in columns are read-only. Marking attendance writes
     * a host_manual check-in record for the RSVP's current or next
     * session (or the session given). The caller is expected to have
     * checked the RsvpPolicy markAttended ability (host only).
     */
    public function markAttended(Rsvp $rsvp, ?ActivitySession $session = null, ?User $checkedInBy = null): Rsvp
    {
        $checkInService = app(CheckInService::class);
        $session = $session ?? $checkInService->ensureSessionFor($rsvp->activity);

        $checkInService->checkInForSession($session, [
            'user_id' => $rsvp->user_id,
            'rsvp_id' => $rsvp->id,
        ], 'host_manual', $checkedInBy);

        return $rsvp->fresh();
    }

    /**
     * Get all RSVPs for an activity.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getActivityRsvps(Activity $activity, ?string $status = null)
    {
        $query = Rsvp::where('activity_id', $activity->id)
            ->with('user');

        if ($status) {
            $query->where('status', $status);
        }

        return $query->orderBy('created_at', 'asc')->get();
    }

    /**
     * Get all RSVPs for a user.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getUserRsvps(User $user, ?string $status = null)
    {
        $query = Rsvp::where('user_id', $user->id)
            ->with('activity');

        if ($status) {
            $query->where('status', $status);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * Get waitlist count for an activity.
     */
    public function getWaitlistCount(Activity $activity): int
    {
        return Rsvp::where('activity_id', $activity->id)
            ->where('status', 'waitlist')
            ->count();
    }

    /**
     * Get attendance statistics for an activity.
     *
     * Spec 021: the attended count comes from the check_ins table,
     * not the legacy attended column on the RSVP row (that column is
     * read-only after cutover and stays false for new check-ins).
     * The return shape is unchanged.
     */
    public function getAttendanceStats(Activity $activity): array
    {
        $rsvps = Rsvp::where('activity_id', $activity->id)->get();
        $attended = CheckIn::where('activity_id', $activity->id)->count();
        $attending = $rsvps->where('status', 'attending')->count();

        return [
            'total_rsvps' => $rsvps->count(),
            'attending' => $attending,
            'maybe' => $rsvps->where('status', 'maybe')->count(),
            'declined' => $rsvps->where('status', 'declined')->count(),
            'waitlist' => $rsvps->where('status', 'waitlist')->count(),
            'attended' => $attended,
            'attendance_rate' => $attending > 0
                ? round(($attended / $attending) * 100, 2)
                : 0,
        ];
    }
}
