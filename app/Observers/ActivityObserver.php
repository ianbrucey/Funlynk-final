<?php

namespace App\Observers;

use App\Models\Activity;
use App\Services\SessionMaterializer;

class ActivityObserver
{
    public function __construct(
        protected SessionMaterializer $materializer
    ) {}

    /**
     * Spec 021: every hosted activity gets its sessions at creation.
     * A single meeting gets one session from its own times; a series
     * activity materializes its pattern. Listings never get sessions
     * (check-in is hosted-only) and cancelled activities get none.
     */
    public function created(Activity $activity): void
    {
        if ($activity->isListing()) {
            return;
        }

        if ($activity->status === 'cancelled') {
            return;
        }

        $this->materializer->materialize($activity);
    }
}
