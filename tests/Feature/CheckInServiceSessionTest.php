<?php

use App\Models\Activity;
use App\Services\CheckInService;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Spec021Fixtures;

beforeEach(function () {
    $this->checkInService = app(CheckInService::class);
    $this->activity = Spec021Fixtures::pilotParkActivity();
});

test('test_session_attendance_counts', function () {
    // C-21-03: attendance counts per session for a recurring activity.
    $rsvps = collect(range(1, 5))->map(fn () => Spec021Fixtures::rsvpAttendee($this->activity));

    $sessions = $this->activity->sessions()->orderBy('starts_at')->get();
    expect($sessions)->toHaveCount(12);

    // The same three attendees check into every session.
    $attending = $rsvps->take(3);

    foreach ($sessions as $session) {
        foreach ($attending as $rsvp) {
            $this->checkInService->checkInForSession($session, [
                'user_id' => $rsvp->user_id,
                'rsvp_id' => $rsvp->id,
            ], 'host_manual', $this->activity->host);
        }
    }

    $stats = $this->checkInService->activityStats($this->activity);

    expect($stats['total_sessions'])->toBe(12);
    expect($stats['total_signups'])->toBe(5);
    expect($stats['total_checked_in'])->toBe(36);

    foreach ($stats['sessions'] as $sessionStat) {
        expect($sessionStat['signups'])->toBe(5);
        expect($sessionStat['checked_in_count'])->toBe(3);
        expect($sessionStat['pending_count'])->toBe(2);
        expect($sessionStat['check_in_percentage'])->toBe(60.0);
    }
});

test('refuses a second check-in for the same person in the same session', function () {
    $rsvp = Spec021Fixtures::rsvpAttendee($this->activity);
    $session = $this->activity->sessions()->orderBy('starts_at')->first();

    $this->checkInService->checkInForSession($session, [
        'user_id' => $rsvp->user_id,
        'rsvp_id' => $rsvp->id,
    ], 'host_manual', $this->activity->host);

    expect(fn () => $this->checkInService->checkInForSession($session, [
        'user_id' => $rsvp->user_id,
        'rsvp_id' => $rsvp->id,
    ], 'host_manual', $this->activity->host))
        ->toThrow(Exception::class, 'already checked in');
});

test('allows the same person in different sessions', function () {
    $rsvp = Spec021Fixtures::rsvpAttendee($this->activity);
    $sessions = $this->activity->sessions()->orderBy('starts_at')->take(2)->get();

    foreach ($sessions as $session) {
        $checkIn = $this->checkInService->checkInForSession($session, [
            'user_id' => $rsvp->user_id,
            'rsvp_id' => $rsvp->id,
        ], 'host_manual', $this->activity->host);

        expect($checkIn->rsvp_id)->toBe($rsvp->id);
    }

    expect($rsvp->checkIns()->count())->toBe(2);
});

test('guest walk-in counts only', function () {
    // An in-window session, so the poster_qr attendee method is allowed.
    $activity = Activity::factory()->create([
        'host_id' => $this->activity->host_id,
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
    ]);

    $session = $activity->sessions()->first();

    $checkIn = $this->checkInService->checkInForSession($session, Spec021Fixtures::walkInGuestIdentity(), 'poster_qr');

    expect($checkIn->isGuest())->toBeTrue();
    expect($checkIn->user_id)->toBeNull();
    expect($checkIn->rsvp_id)->toBeNull();
    expect($this->checkInService->sessionStats($session)['checked_in_count'])->toBe(1);
});

test('refuses attendee check-in outside the window but allows host entry', function () {
    $session = $this->activity->sessions()->orderBy('starts_at')->first();

    // The first pilot session starts days from now: outside the window.
    expect($session->isInCheckInWindow())->toBeFalse();

    $user = Spec021Fixtures::walkInSignedIn();

    expect(fn () => $this->checkInService->checkInForSession($session, [
        'user_id' => $user->id,
        'rsvp_id' => null,
    ], 'qr_scan'))
        ->toThrow(Exception::class, 'Check-in opens 2 hours before');

    // The host can still enter it: paper entry after the session, or
    // early manual entry, both bypass the window (D-21-2).
    $checkIn = $this->checkInService->checkInForSession($session, [
        'user_id' => $user->id,
        'rsvp_id' => null,
    ], 'host_manual', $this->activity->host);

    expect($checkIn->method)->toBe('host_manual');
});

test('performCheckIn lands in the current session and leaves RSVP columns untouched', function () {
    $activity = Activity::factory()->create([
        'host_id' => $this->activity->host_id,
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
    ]);

    $rsvp = Spec021Fixtures::rsvpAttendee($activity);

    $result = $this->checkInService->performCheckIn($rsvp, 'qr_scan', $activity->host);

    expect($result->id)->toBe($rsvp->id);

    // The RSVP check-in columns are read-only after cutover.
    expect($result->checked_in_at)->toBeNull();
    expect($result->attended)->toBeFalse();
    expect($result->check_in_method)->toBeNull();
    expect($result->checked_in_by)->toBeNull();

    // The record is on the session.
    $session = $activity->sessions()->first();
    expect($session->checkIns()->count())->toBe(1);
    expect($session->checkIns()->first()->rsvp_id)->toBe($rsvp->id);
    expect($session->checkIns()->first()->method)->toBe('qr_scan');
});

test('check-ins store no location', function () {
    // C-21-08, schema half. The response half is Ticket 9.
    expect(Schema::hasColumn('check_ins', 'location_coordinates'))->toBeFalse();
    expect(Schema::hasColumn('check_ins', 'latitude'))->toBeFalse();
    expect(Schema::hasColumn('check_ins', 'longitude'))->toBeFalse();
    expect(Schema::hasColumn('activity_sessions', 'location_coordinates'))->toBeFalse();
});
