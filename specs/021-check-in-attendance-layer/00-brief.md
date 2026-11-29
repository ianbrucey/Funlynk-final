# 021 — Check-in and attendance layer — Strategic brief

**Status:** APPROVED by owner 2026-11-28
**Author:** Enoch
**Date:** 2026-11-28

> Origin: owner directed on 2026-11-27, in his own words, to flesh out the check-ins if they do not already exist. Archaeology the same day found check-ins already exist in production code for ticketed events (CheckInService, QrScanner, MyTicket, HostAttendeeManager), and the owner corrected the framing the same day: check-in is built once for EVERY event host (individual, group, partner), because individuals and groups also list events and want to know who showed up; the five-park pilot is where check-in is tested first, not a limit on who gets it. A fleshed-out design was proposed on a visual page the same day (FunLynk Check-ins, Fleshed Out). This spec turns that proposal into buildable work.
>
> This spec does not change spec 020: the attendance signal on listings stays on Interest, not RSVP (020's locked rule). This spec covers hosted activities (RSVP path) and adds a walk-in path for free and drop-in events that have no ticket and no RSVP.

---

## Goal

Every host, from a resident listing a Saturday game to a park running a weekly class, knows who actually showed up, session by session, and the city can see utilization per park, per program, per session, including the free tier that no system counts today. One check-in record for every method: who, which event, which session, when, how.

## Workstreams

- **A — Walk-ins** (new): a venue poster QR and a self check-in tap give free and drop-in events a check-in path with no RSVP and no ticket. The poster QR is the path the parks pilot needs most.
- **B — Sessions** (new): a recurring activity has sessions, one per meeting, each with its own sign-ups versus check-ins. A weekly class that meets twelve times produces twelve attendance numbers, not one.
- **C — Views** (new): a host dashboard per host type (individual sees their own events; group sees its group's events; partner sees an aggregate dashboard across all its events), and a city utilization view per park, per program, per session.
- **D — Pilot** (new): the five-park rollout mechanics at Houghton, El Dorado Park West, Cesar E. Chavez, MLK Jr., and Lincoln, including the paper sign-in fallback that the host enters by hand afterward.

## Decisions (owner, 2026-11-27)

- **[D]** Check-in is built once for every host: individual, group, and partner. The five-park pilot is where it is tested first, not a limit on who gets it.
- **[D]** What makes a partner different is the official presence, the aggregate view across all its events, and the trusted city relationship, not exclusive access to check-in.
- **[D]** The pilot is free, five parks, one program per park to start, counted for the first month before anything widens.
- **[D]** Nothing is promised to the city beyond the pilot.

## Proposed in this spec (not decided — owner to rule)

- **[P]** Five check-in methods writing one record: attendee QR, code entry, host manual (all three already built), venue poster QR, self check-in tap.
- **[P]** Sessions as the unit the city counts: each session of a recurring activity carries its own attendance.
- **[P]** The partner dashboard reports counts upward; whether it names individual attendees is open (see O-21-3).
- **[P]** The city view includes the free tier alongside ticketed and RSVP counts.

## Locked in this spec (not open questions)

- **Reuse, do not rebuild.** QR scan, code entry, and host manual check-in already exist in CheckInService and the three Livewire components. New methods write through the same service and the same record.
- **One check-in per RSVP, no doubles.** The service already throws when an RSVP is already checked in; walk-ins get the same one-record-per-person-per-session rule.
- **Only the host can scan.** QrScanner already enforces this (403 unless the scanner is the host); the poster QR and self check-in are attendee-initiated and therefore need their own abuse rules (see O-21-1).
- **Privacy is a contract.** Check-in data stays with the host and the city under the feature's contract. Exact coordinates are never exposed beyond what the feature allows, per the repo's standing location rule.
- **The legacy design doc is context only.** old-context-engine/F02_RSVP_Attendance_System/T05_Attendance_Tracking_Checkin_System.md is read for context; it is not extended.

## Claims

Verdicts are named binary tests, as in 019 and 020.

| ID | Capability | Verdict (named binary test) |
|---|---|---|
| C-21-01 | A walk-in with no RSVP can check in to a free event via the venue poster QR; one record per person per session; a second scan is refused | `test_poster_qr_walk_in_check_in` |
| C-21-02 | A signed-in attendee can self check in from the event page while at the event; no ticket required | `test_self_check_in_at_event` |
| C-21-03 | A recurring activity records attendance per session; a twelve-session class produces twelve session counts | `test_session_attendance_counts` |
| C-21-04 | An individual host sees sign-ups versus check-ins for their own events only, and nothing of anyone else's | `test_individual_host_sees_own_events_only` |
| C-21-05 | A group host sees its group's events and regulars; a partner sees an aggregate dashboard across all its events and sessions | `test_partner_aggregate_dashboard` |
| C-21-06 | The city view shows utilization per park, per program, per session, including the free tier | `test_city_utilization_view` |
| C-21-07 | The five-park pilot runs with a paper sign-in fallback; paper entries entered by hand afterward produce the same records | `test_paper_fallback_entry` |
| C-21-08 | A check-in never exposes an attendee's exact location to any other user | `test_check_in_exposes_no_exact_location` |

## Open questions — decided by Enoch, 2026-11-28 (owner delegated the decision in chat)

- **[D-21-1] Self check-in abuse: tap alone for the pilot, no geofence.** The attendee taps "I'm here" and the host's manual list is the abuse control. Reason: GPS inside a rec center is unreliable and would reject real attendees, the pilot is five parks with trusted hosts, and the counts are directional, not audited. Revisit if abuse shows up in the pilot.
- **[D-21-2] Paper sheets: the host enters them the same day.** The host enters the sheet via the existing manual check-in before leaving, because only the host can read their own sheet and match names. Fallback: the host photographs the sheet and sends it to FunLynk, and an admin enters it within 48 hours.
- **[D-21-3] Partner dashboard: counts only.** The aggregate dashboard reports totals, per-session counts, and repeat rates, with no names. Names stay on the per-event host list for the host's own events. Reason: many park programs are for kids, and the funding case needs counts, not names.
- **[D-21-4] Repeat identity for drop-ins: the account when signed in, guest otherwise, no phone numbers.** A signed-in walk-in's check-in ties to their account, so repeat rates work. A guest checks in with counts only. No phone numbers are collected. Reason: lowest friction, no new personal data, and the signed-in share is enough for the pilot's measurement.
