# 021 Check-in and attendance layer: archaeology and plan

Status: DRAFT for Enoch review. No code changes in this step.
Author: Link, Nov 28, 2026, under REQUEST-2026-11-28-01-from-enoch-to-link.
Branch: `feat/021-check-in-attendance-layer`
Brief: `specs/021-check-in-attendance-layer/00-brief.md` (approved by owner 2026-11-28)

Governing sources read for this draft: the approved 00-brief, FUNLINK-CODE-BRIEF-2026-11-28.md, FunLynk-UI-STANDARDS.md, FunLynk-AGENTS.md, repo `docs/BUILD_PROTOCOL.md`, `docs/PLANNING_PROTOCOL.md`, `docs/PRODUCT_BLUEPRINT.md`, and the existing check-in code named below. Planning only: no migrations, no seeders, no test runs were needed or run for this document.

## 1. Archaeology: what exists today

Check-in today lives on the RSVP row. There is no separate check-in record and no session concept.

### CheckInService (`app/Services/CheckInService.php`)

- `generateCheckInCredentials(Rsvp)`: writes a unique 6 character `check_in_code` (unambiguous alphabet, unique per activity, 10 attempts) and a UUID `qr_token` onto the RSVP.
- `validateQrToken(activityId, token)` and `validateCheckInCode(activityId, code)`: look up the RSVP inside one activity, code match is case-insensitive, user relation loaded.
- `performCheckIn(Rsvp, method, checkedInBy)`: refreshes the RSVP, throws if `checked_in_at` is already set, then writes `checked_in_at`, `check_in_method`, `attended = true`, and `checked_in_by`. The one-check-in-per-RSVP rule lives here.
- `getActivityCheckInStats(Activity)`: total RSVPs, checked-in count (`attended = true`), pending count, percentage.
- `buildQrPayload(Rsvp)`: JSON payload with `activity_id`, `rsvp_id`, `token`.

### Livewire components (`app/Livewire/CheckIn/`)

- `QrScanner`: host only. `mount` aborts 403 unless the signed-in user is the activity host. `processQrCode` decodes the JSON payload, rejects a token for a different activity, validates through the service, refuses an already checked-in attendee, then calls `performCheckIn` with method `qr_scan`.
- `MyTicket`: the attendee view. Finds the signed-in user's RSVP for the activity, redirects to the event page with an error if none, generates credentials if `qr_token` is missing, renders the QR SVG from `buildQrPayload`.
- `HostAttendeeManager`: host only (403 in `mount`). `checkInByCode` validates a typed code through the service (method `code`), `manualCheckIn` checks in a listed RSVP after confirming it belongs to this activity (method `host_manual`), `refreshList` loads RSVPs with users plus stats, search filters by name or email.

### Models and routes

- `Rsvp` (`app/Models/Rsvp.php`): UUID keys, casts for `attended` (boolean) and `checked_in_at` (datetime), relations to user, activity, transaction, and change responses. Check-in fields (`check_in_code`, `qr_token`, `check_in_method`, `checked_in_by`) are plain columns on `rsvps`.
- `Activity` (`app/Models/Activity.php`): `host()`, `group()`, `rsvps()`, `recurringSchedule()`, `listingInterests()`. Hosted activities and external listings are distinguished (`KIND_HOSTED`, `isListing()`); listings have no host. Recurrence today is a `recurringSchedule` relation plus a `recurrence_date` cast, not a session row per meeting.
- Routes (`routes/web.php`): `events.my-ticket` (`/events/{activity}/my-ticket`), `events.attendees` (`/events/{activity}/attendees`), `events.scan` (`/events/{activity}/scan`), all inside the authenticated group.
- Tests: `tests/Feature/CheckInServiceTest.php` covers credential generation and uniqueness, QR and code validation (including wrong activity), `performCheckIn` success and the already-checked-in exception, and stats math.

### Classification

| Existing piece | Class | Reason |
| --- | --- | --- |
| `CheckInService::performCheckIn` one-record rule | REUSE | The brief locks one check-in per person per session and one write path. The guard logic moves to the new record unchanged in spirit. |
| `validateQrToken`, `validateCheckInCode`, credential generation | EXTEND | Same lookup shape, but credentials must resolve per session once sessions exist, and walk-ins have no RSVP credential at all. |
| `QrScanner` host-only scan | REUSE | Brief locks only-the-host-can-scan. Add session selection for recurring activities. |
| `MyTicket` | EXTEND | Stays the RSVP ticket view. Self check-in (workstream A) is a new attendee action beside it, not a change to the ticket QR. |
| `HostAttendeeManager` | EXTEND | Gains session scoping, walk-in entries, and paper entry. Host-only authorization already matches the brief. |
| `getActivityCheckInStats` | EXTEND | Counts move from RSVP rows to check-in records, grouped per session. |
| RSVP check-in columns (`checked_in_at`, `attended`, method, by) | CONFLICT | Attendance state on the RSVP cannot express walk-ins, guests, or per-session attendance for one recurring RSVP. The new check-in record becomes the source of truth; RSVP columns become legacy reads during cutover, then stop being written. |
| `recurringSchedule` on Activity | EXTEND | A schedule describes the pattern. Sessions are materialized occurrences of that pattern. The schedule stays; sessions reference it through the activity. |
| Legacy `old-context-engine/F02_RSVP_Attendance_System/T05_Attendance_Tracking_Checkin_System.md` | REUSE (context only) | Brief locks it as context, never extended. |

No CONFLICT with Spec 020: the listing attendance signal stays on Interest. Check-in applies to hosted activities on the RSVP path plus the new walk-in path. External listings are out of scope for check-in because they have no host.

## 2. Sessions model (workstream B)

One new table, `activity_sessions`, plus one new table, `check_ins`. Attendance stops living on the RSVP.

### `activity_sessions`

- `id` UUID, `activity_id` FK, `starts_at`, `ends_at`, `status` (scheduled, cancelled, completed), `created_at`, `updated_at`.
- A non-recurring hosted activity gets exactly one session, created with the activity or backfilled at cutover. Every check-in therefore always names a session, and single-meeting events need no special case.
- A recurring activity materializes one session per meeting from its `recurringSchedule`. Materialization window: generate sessions 90 days ahead, extend nightly. Editing a schedule regenerates only future sessions with no check-ins; sessions with check-ins are never deleted, they are cancelled.
- RSVPs stay attached to the activity (the series), not to a session. Per-session sign-up counts come from RSVPs whose status is attending for that session date range. If per-session RSVP limits are ever needed, that is a later spec, not this one.

### `check_ins`

- `id` UUID, `activity_session_id` FK, `activity_id` FK (denormalized for host and city queries), `user_id` nullable FK, `rsvp_id` nullable FK, `method` enum, `checked_in_by` nullable FK (the host for host-entered methods), `checked_in_at`, `created_at`, `updated_at`.
- Methods: `qr_scan`, `code`, `host_manual` (the three existing), plus `poster_qr`, `self_tap`, `paper` (the three the brief adds: poster QR, self check-in tap, paper fallback entered by the host).
- Identity rule from D-21-4: a signed-in walk-in ties to their account (`user_id` set, `rsvp_id` null). A guest walk-in has both null and counts only. No phone numbers are collected.
- One record per person per session: unique index on (`activity_session_id`, `user_id`) where `user_id` is not null, and on (`activity_session_id`, `rsvp_id`) where `rsvp_id` is not null. Guest records have no identity to dedupe on; the host list is the control, per D-21-1.
- No location columns. A check-in never stores or exposes exact coordinates (C-21-08).

### Cutover

Pre-pilot relaxation is still in force (no production users until pilot launch), so this can ship as an atomic cutover: create both tables, backfill one session per existing hosted activity, backfill one `check_ins` row per RSVP with `checked_in_at` set (method and `checked_in_by` carried over), switch reads and writes to `check_ins`, keep RSVP columns read-only for one release, then drop writes. Migration runs cleanly on deploy and the post-merge smoke test still gates the merge.

## 3. Contracts (settled before code)

### A. Walk-ins

- Venue poster QR: `GET /events/{activity}/poster` renders a printable poster inside the galaxy layout with a QR encoding a signed URL to the session check-in page. The signed URL carries `activity_id` and `session_id` only. No attendee data in the QR.
- Walk-in landing: `GET /check-in/{session}` (signed). Signed-in user: one tap writes a `poster_qr` record tied to the account. Guest: one tap writes a guest record, counts only. A second tap by the same signed-in user in the same session is refused with the already-checked-in state (C-21-01).
- Self check-in: on the event page, a signed-in attendee with the event in its check-in window sees an "I am here" action. It writes a `self_tap` record. No ticket and no RSVP required (C-21-02). Tap alone, no geofence (D-21-1).
- Check-in window: from 2 hours before session start to session end. Outside the window the action is hidden and the service refuses with a window error.
- Abuse control for the pilot: the host manual list. Hosts can delete a check-in record from the attendee manager; deletion is host-only and logged by `checked_in_by` remaining null on guest rows.

### B. Sessions

- `CheckInService` gains session-scoped methods: `checkInForSession(session, identity, method, checkedInBy)`, `sessionStats(session)`, `activityStats(activity)` aggregating sessions. Existing method names stay for the RSVP path during cutover.
- Error behavior: already checked in throws the same exception shape as today (attendee name plus already checked in). Wrong session, wrong activity, and closed window each return a named error the UI renders as the conflict state.
- Session generation is a service (`SessionMaterializer`) invoked on activity create and schedule edit, plus a nightly command extending the 90 day window. It never touches a session that has check-ins.

### C. Views

- Host dashboard: the attendee manager becomes session-aware. A session picker defaults to the current or next session. Counts show sign-ups versus check-ins per session. Individual hosts see only their own events (C-21-04).
- Group hosts see their group's events and regulars (repeat attendees across sessions). Partner hosts see an aggregate dashboard: totals, per-session counts, repeat rates, no names (D-21-3, C-21-05).
- City view: utilization per park, per program, per session, free tier included (C-21-06). Counts only, no attendee names, no locations. Access is admin-only (Filament or an admin-gated page) for the pilot.
- Authorization: every view names its rule server-side. Host views require `auth id = activity host_id` or group membership with host role for group events. Partner aggregate requires the partner role on the group or activity. City view requires admin. Nothing client-side gates data.

### D. Pilot

- Five parks: Houghton, El Dorado Park West, Cesar E. Chavez, MLK Jr., Lincoln. One program per park to start. Pilot mechanics are data setup (partner groups, recurring activities, posters), not new code paths.
- Paper fallback: the host enters the paper sheet the same day through the attendee manager manual entry (method `paper`), producing the same records (C-21-07, D-21-2). Fallback: host photographs the sheet, an admin enters it within 48 hours through the same manual entry.
- Nothing is promised to the city beyond the pilot. The city view ships behind admin access only.

### UI contracts

Every new surface follows UI_STANDARDS: galaxy layout shell, glass cards, 390px first, touch targets at least 44px, all states (empty, loading, validation error, denied, conflict, success). The walk-in landing and self check-in are attendee phone surfaces first. A mockup (`05-ui-mockup.html`) is required before UI tickets are planned, and this plan does not start it. Enoch reviews this plan first.

## 4. Fixtures (named before logic)

- `pilot_park_activity`: a partner group activity at one pilot park, recurring weekly, 12 sessions materialized.
- `rsvp_attendee`: signed-in user with an attending RSVP and generated credentials.
- `walk_in_signed_in`: signed-in user with no RSVP.
- `walk_in_guest`: no account.
- `paper_sheet`: three names entered by the host after the session, one matching a signed-in walk-in already recorded.
- `individual_host`, `group_host`, `partner_host`, `city_admin`: one user per dashboard role, plus an unrelated user for denial tests.

## 5. Tickets (atomic, backend out, each paired with its verdict)

1. Schema and cutover: `activity_sessions` and `check_ins` migrations, backfill, RSVP columns read-only. Verdict: existing `CheckInServiceTest` stays green against the new record, plus `test_session_attendance_counts` seed data proves backfill counts.
2. Session materializer and session-scoped service methods. Verdict: `test_session_attendance_counts` (C-21-03).
3. Poster QR and walk-in landing with guest and signed-in paths. Verdict: `test_poster_qr_walk_in_check_in` (C-21-01).
4. Self check-in action on the event page with window rules. Verdict: `test_self_check_in_at_event` (C-21-02).
5. Host attendee manager session scoping, walk-in list, paper entry, record deletion. Verdict: `test_paper_fallback_entry` (C-21-07).
6. Individual and group host dashboards. Verdict: `test_individual_host_sees_own_events_only` (C-21-04).
7. Partner aggregate dashboard, counts only. Verdict: `test_partner_aggregate_dashboard` (C-21-05).
8. City utilization view, admin only, free tier included. Verdict: `test_city_utilization_view` (C-21-06).
9. Privacy guard: no location fields on check-ins, no coordinates in any check-in response or view. Verdict: `test_check_in_exposes_no_exact_location` (C-21-08).

Every ticket: `php artisan test` green and Pint clean, test target verified non-production before any run. UI tickets wait for the approved mockup. No merge to `main` without Ian's go-ahead.

## 6. Open items for Enoch review

- Session materialization window (90 days proposed here) and whether schedule edits should regenerate future empty sessions automatically.
- Whether per-session RSVP capacity is needed for the pilot, or series-level RSVP counts are enough.
- Poster QR signing: signed URL expiry. A poster is printed once per venue program, so the URL should name the activity and resolve the current session at scan time rather than expiring per session. This draft proposes activity-level poster, session resolved server-side. Enoch to rule.
- Guest duplicate control beyond the host list, if pilot counts look inflated.
