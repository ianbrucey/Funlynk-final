<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActivitySession extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_COMPLETED = 'completed';

    public const STATUSES = [
        self::STATUS_SCHEDULED,
        self::STATUS_CANCELLED,
        self::STATUS_COMPLETED,
    ];

    /**
     * Check-in opens this many hours before the session starts
     * (brief D-21, plan contract A). Attendee-initiated methods are
     * refused outside the window; host-entered methods are not.
     */
    public const CHECK_IN_WINDOW_HOURS = 2;

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    public function isScheduled(): bool
    {
        return $this->status === self::STATUS_SCHEDULED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function hasCheckIns(): bool
    {
        return $this->checkIns()->exists();
    }

    /**
     * The check-in window opens two hours before the session starts.
     */
    public function windowOpensAt(): Carbon
    {
        return $this->starts_at->copy()->subHours(self::CHECK_IN_WINDOW_HOURS);
    }

    /**
     * Whether the given moment (default now) falls inside the
     * check-in window: from two hours before start to session end.
     * A session with no end time stays open once its window opens.
     */
    public function isInCheckInWindow(?Carbon $at = null): bool
    {
        $at = $at ?? now();

        if ($at->lt($this->windowOpensAt())) {
            return false;
        }

        if ($this->ends_at !== null && $at->gt($this->ends_at)) {
            return false;
        }

        return true;
    }

    public function scopeScheduled($query)
    {
        return $query->where('status', self::STATUS_SCHEDULED);
    }

    public function scopeUpcoming($query)
    {
        return $query->scheduled()->where('starts_at', '>', now())->orderBy('starts_at');
    }

    public function scopeForActivity($query, string $activityId)
    {
        return $query->where('activity_id', $activityId)->orderBy('starts_at');
    }
}
