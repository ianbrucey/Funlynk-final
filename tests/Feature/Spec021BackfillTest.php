<?php

use App\Models\Activity;
use App\Models\Rsvp;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->host = User::factory()->create();
    $this->activity = Activity::factory()->create([
        'host_id' => $this->host->id,
        'start_time' => now()->subDays(2)->setTime(10, 0),
        'end_time' => now()->subDays(2)->setTime(11, 0),
    ]);

    // Remove the session the observer created at activity creation,
    // so the backfill's own session creation is what the test
    // exercises.
    DB::table('activity_sessions')->where('activity_id', $this->activity->id)->delete();
});

function runBackfillMigration(): void
{
    $migration = require database_path('migrations/2026_11_29_000003_backfill_sessions_and_check_ins.php');
    $migration->up();
}

test('backfills one session and one check-in row per checked-in RSVP', function () {
    $checkedIn = Rsvp::factory()->count(2)->create([
        'activity_id' => $this->activity->id,
        'status' => 'attending',
        'attended' => true,
        'checked_in_at' => now()->subDays(2)->setTime(10, 30),
        'check_in_method' => 'qr_scan',
        'checked_in_by' => $this->host->id,
    ]);

    Rsvp::factory()->create([
        'activity_id' => $this->activity->id,
        'status' => 'attending',
        'attended' => false,
        'checked_in_at' => null,
    ]);

    runBackfillMigration();

    $sessions = DB::table('activity_sessions')->where('activity_id', $this->activity->id)->get();
    expect($sessions)->toHaveCount(1);
    expect($sessions->first()->status)->toBe('completed');

    $checkIns = DB::table('check_ins')->where('activity_id', $this->activity->id)->get();
    expect($checkIns)->toHaveCount(2);
    expect($checkIns->pluck('rsvp_id')->sort()->values()->all())
        ->toBe($checkedIn->pluck('id')->sort()->values()->all());

    foreach ($checkIns as $checkIn) {
        expect($checkIn->method)->toBe('qr_scan');
        expect($checkIn->checked_in_by)->toBe($this->host->id);
        expect($checkIn->activity_session_id)->toBe($sessions->first()->id);
    }
});

test('maps legacy check-in methods', function () {
    $manualCode = Rsvp::factory()->create([
        'activity_id' => $this->activity->id,
        'status' => 'attending',
        'checked_in_at' => now()->subDays(2)->setTime(10, 15),
        'check_in_method' => 'manual_code',
    ]);

    $noMethod = Rsvp::factory()->create([
        'activity_id' => $this->activity->id,
        'status' => 'attending',
        'checked_in_at' => now()->subDays(2)->setTime(10, 20),
        'check_in_method' => null,
    ]);

    runBackfillMigration();

    $byRsvp = DB::table('check_ins')->where('activity_id', $this->activity->id)->get()->keyBy('rsvp_id');

    expect($byRsvp[$manualCode->id]->method)->toBe('code');
    expect($byRsvp[$noMethod->id]->method)->toBe('host_manual');
});

test('backfill is idempotent', function () {
    Rsvp::factory()->create([
        'activity_id' => $this->activity->id,
        'status' => 'attending',
        'checked_in_at' => now()->subDays(2)->setTime(10, 30),
        'check_in_method' => 'code',
    ]);

    runBackfillMigration();
    runBackfillMigration();

    expect(DB::table('activity_sessions')->where('activity_id', $this->activity->id)->count())->toBe(1);
    expect(DB::table('check_ins')->where('activity_id', $this->activity->id)->count())->toBe(1);
});
