<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 021, Ticket 1: one row per meeting of a hosted activity.
     * A non-recurring activity gets exactly one session; a recurring
     * activity materializes one session per meeting from its schedule.
     * The (activity_id, starts_at) pair is the idempotency key the
     * materializer and the backfill both rely on.
     */
    public function up(): void
    {
        Schema::create('activity_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('activity_id')->constrained()->cascadeOnDelete();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at')->nullable();
            $table->string('status', 20)->default('scheduled');
            $table->timestampsTz();

            $table->unique(['activity_id', 'starts_at']);
            $table->index(['activity_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_sessions');
    }
};
