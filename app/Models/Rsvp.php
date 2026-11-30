<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Rsvp extends Model
{
    use HasFactory;
    use HasUuids;

    protected static function booted(): void
    {
        // Spec 021 cutover: the RSVP check-in columns are read-only.
        // Attendance now lives on the check_ins table; writes go
        // through CheckInService. Creating a row with those columns
        // set (factories, the backfill) is still allowed, so only
        // updates are guarded.
        static::updating(function (Rsvp $rsvp) {
            $legacy = ['checked_in_at', 'check_in_method', 'attended', 'checked_in_by'];

            if ($rsvp->isDirty($legacy)) {
                throw new \RuntimeException('RSVP check-in columns are read-only since Spec 021; write attendance through CheckInService.');
            }
        });

        static::updated(function (Rsvp $rsvp) {
            if ($rsvp->wasChanged('status') && $rsvp->getOriginal('status') === 'attending' && $rsvp->status !== 'attending') {
                app(\App\Services\EventNeedService::class)->releaseForUser((string) $rsvp->activity_id, (string) $rsvp->user_id);
            }
        });

        static::deleted(function (Rsvp $rsvp) {
            app(\App\Services\EventNeedService::class)->releaseForUser((string) $rsvp->activity_id, (string) $rsvp->user_id);
        });
    }

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_paid' => 'boolean',
            'attended' => 'boolean',
            'payment_amount' => 'integer',
            'checked_in_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class);
    }

    public function changeResponses(): HasMany
    {
        return $this->hasMany(RsvpChangeResponse::class);
    }

    /**
     * Spec 021: the check-in records for this RSVP, one per session
     * attended. This is the source of truth for attendance now; the
     * legacy checked_in_at / attended columns on this row are
     * read-only.
     */
    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    /**
     * Get pending change response for the active refund window
     */
    public function pendingChangeResponse()
    {
        return $this->hasOne(RsvpChangeResponse::class)
            ->whereNull('response')
            ->whereHas('refundWindow', function ($query) {
                $query->where('status', ActivityRefundWindow::STATUS_ACTIVE)
                    ->where('expires_at', '>', now());
            });
    }

    /**
     * Check if this RSVP has a pending change response
     */
    public function hasPendingChangeResponse(): bool
    {
        return $this->pendingChangeResponse()->exists();
    }
}
