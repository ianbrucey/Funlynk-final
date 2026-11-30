<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 021, Ticket 1: attendance stops living on the RSVP row.
     * One check_ins row per person per session. Signed-in walk-ins
     * carry user_id with a null rsvp_id; guests carry neither and
     * count only (D-21-4). No location columns anywhere on this
     * table: a check-in never stores or exposes exact coordinates
     * (C-21-08).
     *
     * The two partial unique indexes enforce one record per person
     * per session. Plain unique indexes would also work on Postgres
     * (NULLs are distinct there), but the partial form states the
     * rule exactly as the plan words it.
     */
    public function up(): void
    {
        Schema::create('check_ins', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('activity_session_id')->constrained('activity_sessions')->cascadeOnDelete();
            $table->foreignUuid('activity_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('rsvp_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('method', ['qr_scan', 'code', 'host_manual', 'poster_qr', 'self_tap', 'paper']);
            $table->foreignUuid('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('checked_in_at');
            $table->timestampsTz();

            $table->index('activity_id');
            $table->index('user_id');
            $table->index('method');
            $table->index('checked_in_at');
        });

        DB::statement('CREATE UNIQUE INDEX check_ins_session_user_unique ON check_ins (activity_session_id, user_id) WHERE user_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX check_ins_session_rsvp_unique ON check_ins (activity_session_id, rsvp_id) WHERE rsvp_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('check_ins');
    }
};
