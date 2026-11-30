<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckIn extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    public const METHOD_QR_SCAN = 'qr_scan';

    public const METHOD_CODE = 'code';

    public const METHOD_HOST_MANUAL = 'host_manual';

    public const METHOD_POSTER_QR = 'poster_qr';

    public const METHOD_SELF_TAP = 'self_tap';

    public const METHOD_PAPER = 'paper';

    public const METHODS = [
        self::METHOD_QR_SCAN,
        self::METHOD_CODE,
        self::METHOD_HOST_MANUAL,
        self::METHOD_POSTER_QR,
        self::METHOD_SELF_TAP,
        self::METHOD_PAPER,
    ];

    /**
     * Methods only a host enters (paper entry after the session,
     * manual check-in from the attendee manager). These bypass the
     * check-in window so late entry works (D-21-2).
     */
    public const HOST_METHODS = [
        self::METHOD_HOST_MANUAL,
        self::METHOD_PAPER,
    ];

    /**
     * Methods an attendee initiates. These are window-enforced.
     */
    public const ATTENDEE_METHODS = [
        self::METHOD_QR_SCAN,
        self::METHOD_CODE,
        self::METHOD_POSTER_QR,
        self::METHOD_SELF_TAP,
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function activitySession(): BelongsTo
    {
        return $this->belongsTo(ActivitySession::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rsvp(): BelongsTo
    {
        return $this->belongsTo(Rsvp::class);
    }

    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    /**
     * A guest walk-in: no account and no RSVP, counts only (D-21-4).
     */
    public function isGuest(): bool
    {
        return $this->user_id === null && $this->rsvp_id === null;
    }

    /**
     * A walk-in of either kind: no RSVP, signed in or guest.
     */
    public function isWalkIn(): bool
    {
        return $this->rsvp_id === null;
    }

    public function isHostEntered(): bool
    {
        return in_array($this->method, self::HOST_METHODS, true);
    }

    public function scopeForSession($query, string $sessionId)
    {
        return $query->where('activity_session_id', $sessionId);
    }

    public function scopeSignedIn($query)
    {
        return $query->whereNotNull('user_id');
    }

    public function scopeGuests($query)
    {
        return $query->whereNull('user_id')->whereNull('rsvp_id');
    }
}
