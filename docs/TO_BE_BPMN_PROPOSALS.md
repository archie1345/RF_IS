# RF_IS — To-Be BPMN Proposals & Decision Catalog

This document defines **selectable To-Be BPMN redesign proposals** derived from [AS_IS_BPMN_FEATURE_FLOWS.md](file:///home/arch13/code/laravel/RF_IS/docs/AS_IS_BPMN_FEATURE_FLOWS.md), with a **deep dive on Session Creation, Scheduling & Lifecycle (`TB-SC-01` through `TB-SC-07`)** plus modular To-Be proposals across all connected domains.

> [!IMPORTANT]
> **Approval Recorded (2026-12-07):** All **21 proposals** are **APPROVED** for phased implementation (`P0 -> P1 -> P2`) using the recommended policy choices (`TB-SC-01` Option A, `TB-SC-02` Option A, `TB-SC-04` Option A, `TB-AT-01` Option B, `TB-FN-02` Option A) and **Email + In-App** notifications. See [IMPLEMENTATION_ROADMAP.md](file:///home/arch13/code/laravel/RF_IS/docs/IMPLEMENTATION_ROADMAP.md) for the phased build plan.

---

## Master Approval Matrix (All 21 Proposals)

| ID         | Area               | To-Be Change Summary                                                                                | Policy Options                                                                                                              | Priority | Effort   | Status                        |
| ---------- | ------------------ | --------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------- | -------- | -------- | ----------------------------- |
| `TB-SC-01` | Session Creation   | Unified session payload & 1-to-many weekly schedules per Class                                      | **Option A (Rec):** Multi-slot builder in Class + Schedule sync / **Option B:** Decouple Class roster from Schedule slots   | P0       | Medium   | **Approved (Option A)**       |
| `TB-SC-02` | Session Creation   | Admin coach picker (`coach_id` / `coach_ids`) & Coach ad-hoc approval policy                        | **Option A (Rec):** Coach ad-hoc creates `CONFIRMED` / **Option B:** Coach ad-hoc starts as `DRAFT` for Admin approval      | P0       | Low      | **Approved (Option A)**       |
| `TB-SC-03` | Session Cron       | Override-safe `00:15` generator & branch/global Holiday Blackout Calendar                           | None (protects deleted/canceled/edited sessions & volunteer coaches)                                                        | P0       | Medium   | **Approved**                  |
| `TB-SC-04` | Scheduling         | Interval time-overlap conflict check on schedules & sessions                                        | **Option A (Rec):** Block coach/class overlap, warn on same-branch multi-mat / **Option B:** Hard-block same-branch overlap | P1       | Low      | **Approved (Option A)**       |
| `TB-SC-05` | Attendance Init    | Just-in-time attendance init & lock session edits only on real check-in history                     | None (removes instant edit lock, picks up mid-week athletes, cleans canceled `ABSENT`)                                      | P0       | Medium   | **Approved**                  |
| `TB-SC-06` | Session Coverage   | Split `NEEDS_ASSISTANT` (co-coach join -> `CONFIRMED`) vs Substitute primary transfer               | None (adds explicit substitute vs assistant coverage flow)                                                                  | P1       | Low      | **Approved**                  |
| `TB-SC-07` | Athlete Visibility | Scoped Athlete dated-session calendar & cancellation/reschedule notifications                       | None (exposes one-day/canceled/time-changed sessions to eligible athletes)                                                  | P1       | Medium   | **Approved (Email + In-App)** |
| `TB-AT-01` | QR Attendance      | Enforce Branch GPS geofence (`attendance_radius_meters`) during QR scan                             | **Option A:** Hard-block outside radius / **Option B (Rec):** Soft-flag for coach review                                    | P0       | Medium   | **Approved (Option B)**       |
| `TB-AT-02` | QR Attendance      | Configurable QR auto-expiry (`attendance_closes_at` TTL) & auto-`LATE` threshold                    | None (prevents stale QRs & late scans marked `PRESENT`)                                                                     | P0       | Low      | **Approved**                  |
| `TB-AT-03` | Attendance         | Athlete self-service `EXCUSED` (`Izin`/`Sakit`) request & Coach approval workflow                   | None (replaces out-of-band chat messages)                                                                                   | P2       | Medium   | **Approved**                  |
| `TB-PR-01` | Coach Attendance   | Configurable check-in grace window (`+24h`) & 1-click prompt on sheet/QR open                       | None (prevents missed payroll from midnight cutoff)                                                                         | P1       | Low      | **Approved**                  |
| `TB-PR-02` | Coach Payroll      | Coach contract rate card + `DRAFT -> APPROVED -> PAID` payroll with payout proof                    | None (replaces single-step immutable receipt)                                                                               | P1       | Medium   | **Approved**                  |
| `TB-FN-01` | Tuition Cron       | Resilient catch-up scheduler (`now >= scheduledAt` + `last_generated_period` + CLI audit log)       | None (fixes missed-minute monthly billing failure)                                                                          | P0       | Low      | **Approved**                  |
| `TB-FN-02` | Payments           | Multi-invoice settlement & faster verification                                                      | **Option A:** Multi-bill batch receipt upload / **Option B:** Dynamic QRIS / VA gateway webhook                             | P1       | Med/High | **Approved (Option A)**       |
| `TB-FN-03` | Billing Alerts     | Automated Email / In-App / WhatsApp alerts on invoice issue, due date & proof rejection             | None (notifies Athlete + Guardian contact)                                                                                  | P1       | Medium   | **Approved (Email + In-App)** |
| `TB-CH-01` | Championships      | Auto-promote `EventRegistration.status` to `CONFIRMED` on full fee settlement                       | None (fixes paid participants stuck in `PENDING`)                                                                           | P0       | Low      | **Approved**                  |
| `TB-CH-02` | Achievements       | Auto-record `UserAchievement` only for `GOLD` / `SILVER` / `BRONZE` (exclude `NONE`)                | None (removes non-medal clutter)                                                                                            | P0       | Low      | **Approved**                  |
| `TB-CH-03` | Championships      | Allow multi-category entries `(event_id, athlete_id, category)` & default `create_payment = true`   | None (fixes single-category block & unpaid managed entries)                                                                 | P1       | Low      | **Approved**                  |
| `TB-ID-01` | Accounts           | Auto-create `Athlete` profile on `athlete` role sync & allow Admin manual activation of `invited`   | None (unblocks QR & events for new athletes)                                                                                | P0       | Low      | **Approved**                  |
| `TB-ID-02` | Onboarding         | Single-transaction Athlete Onboarding Wizard (Account + Profile + Branch/Group + Guardian)          | None (replaces 4 separate forms)                                                                                            | P2       | Medium   | **Approved**                  |
| `TB-ID-03` | Architecture       | Consolidate scattered routes, unify `TrainingGroup` vs `TrainingClass` naming & queue heavy exports | None (improves maintainability & request reliability)                                                                       | P2       | Medium   | **Approved**                  |

---

# Part I: Deep-Dive To-Be BPMN — Session Creation, Scheduling & Lifecycle (`TB-SC-01` .. `TB-SC-07`)

## 1.1 Why Session Creation Needs Redesign (6 Code-Verified As-Is Defects)

1. **Pure Admin Blocked & No Coach Picker on Ad-Hoc Sessions**: [CreateSession.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/CreateSession.php#L20-L26) resolves the creator via `resolveSessionCoachId($user, null)` and [SessionMutationRules.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Requests/Sessions/Concerns/SessionMutationRules.php#L10-L22) omits `coach_id`, `coach_ids`, `session_type`, and `dedicated_athlete_id`. Any pure Admin (without a `coach` role) hits `422 Coach is required for attendance session`, and Admins cannot assign or reassign coaches in [UpdateSession.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/UpdateSession.php#L30-L37).
2. **3 Competing Creation Paths & 1-to-1 Class Schedule Overwrite**: Sessions originate from Class CRUD ([GroupController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/GroupController.php#L375-L503)), Weekly Schedule CRUD ([WeeklyScheduleController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Training/WeeklyScheduleController.php)), or Ad-Hoc Session CRUD ([SessionController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/SessionController.php#L130-L148)). `GroupController::syncWeeklySchedule()` ([lines 400, 425-426](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/GroupController.php#L400-L426)) calls `updateOrCreate(['group_id' => $group->group_id])`, forcing a 1-to-1 relationship per Class even though `/training-schedule` supports multiple weekly days per Class.
3. **`00:15` Nightly Cron Clobbers Deletions, Cancellations & Volunteer Coaches**: [GenerateWeeklyTrainingSessions.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/GenerateWeeklyTrainingSessions.php#L60-L65) calls `refreshSessionFromSchedule()` ([lines 183-235](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/GenerateWeeklyTrainingSessions.php#L183-L235)) on every future session, which:
    - restores soft-deleted future sessions (`$session->restore()`), resurrecting deleted holiday dates;
    - overwrites `'status' => 'CONFIRMED'`, reverting `CANCELED` or `NEEDS_ASSISTANT` sessions back to `CONFIRMED`;
    - calls `$session->assignedCoaches()->sync($coachIds)`, detaching volunteer coaches who joined via `POST /sessions/{session}/join`.
4. **Immediate Edit Lock Caused by Pre-Initialized `ABSENT` Rows**: [CreateSession.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/CreateSession.php#L44) and [GenerateWeeklyTrainingSessions.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/GenerateWeeklyTrainingSessions.php#L77) invoke [InitializeSessionAttendance.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Attendance/InitializeSessionAttendance.php#L14-L56) at creation time (even 14 days ahead or on `DRAFT` sessions). [UpdateSession.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/UpdateSession.php#L50-L96) then checks `$session->attendances()->exists()`, which is immediately `true`, locking `branch_id`, `group_id`, `session_date`, `start_time`, and `end_time` against typo fixes or reschedules before any check-in occurs. Mid-week new athletes are also omitted from pre-generated sheets, and `CANCELED` sessions retain `ABSENT` rows.
5. **No Interval Overlap Conflict Detection & No Holiday Blackouts**: `WeeklyScheduleController::scheduleWindowExists()` ([lines 332-352](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Training/WeeklyScheduleController.php#L332-L352)) only rejects exact `start_time` + `end_time` matches; `CreateSession` has no overlap check; no holiday blackout table exists.
6. **Incomplete `NEEDS_ASSISTANT` Transitions & Zero Athlete Visibility**: `POST /sessions/{session}/join` leaves `status = NEEDS_ASSISTANT` unchanged, and `/sessions` is blocked for athletes ([web.php](file:///home/arch13/code/laravel/RF_IS/routes/web.php#L74)).

---

## 1.2 Master To-Be Session Creation & Lifecycle BPMN

```mermaid
flowchart TD
    subgraph Admin["Admin"]
        S1(["Start: Create Class / Schedule / Ad-hoc Session"]) --> T1["Select class/type, branch, coach_id, coach_ids, date/day & time"]
        T2["Manage training_holidays blackout dates"]
        T3["Review DRAFT coach proposals if Option B enabled"]
    end

    subgraph Coach["Coach"]
        S2(["Start: Propose / Create Ad-hoc Session"]) --> T4["Submit ad-hoc session for assigned class or private athlete"]
        T5["Request Assistant or Substitute / Volunteer via Join"]
    end

    subgraph Scheduler["Scheduler (Daily 00:15)"]
        TM1(["Timer: Daily 00:15"]) --> T6["Read active WeeklyTrainingSchedules (14-day window)"]
        T6 --> G1{"Date in training_holidays?"}
        G1 -->|Yes| T7["Skip generation for blackout date"]
        G1 -->|No| G2{"Existing session trashed or manually overridden?"}
        G2 -->|Yes| T8["Preserve override, status, times & volunteer coaches"]
        G2 -->|No| T9["Create/sync CONFIRMED session without pre-inserting ABSENT rows"]
    end

    subgraph Engine["Unified Session Engine"]
        T1 --> T10["Validate scope, coach_id & interval overlap"]
        T4 --> T10
        T10 --> G3{"Overlap or invalid scope?"}
        G3 -->|Hard conflict| E1(("End: 422 Conflict error"))
        G3 -->|Valid| G4{"Maker-checker DRAFT policy active?"}
        G4 -->|Yes (Coach Option B)| T11["Save TrainingSession as DRAFT & notify Admin"]
        G4 -->|No| T12["Save TrainingSession as CONFIRMED & sync coaches"]
        T3 --> T12
        T5 --> T13["Add co-coach or transfer primary coach & flip status to CONFIRMED"]
        T12 --> T14["Just-In-Time Attendance Init only when sheet/QR opens on session day"]
        T14 --> E2(("End: Session active & attendance ready"))
    end

    subgraph Athlete["Athlete"]
        T12 -.->|Dated feed| T15["View confirmed, ad-hoc & canceled sessions in calendar"]
        T13 -.->|Alert| T15
        T15 --> E3(("End: Athlete informed"))
    end
```

### To-Be Session Lifecycle State Diagram

```mermaid
stateDiagram-v2
    [*] --> DRAFT: Coach proposes ad-hoc (Option B) or Admin saves draft
    [*] --> CONFIRMED: Admin creates, Coach confirms (Option A), or 00:15 generator
    DRAFT --> CONFIRMED: Admin approves / publishes
    DRAFT --> CANCELED: Admin rejects or cancels
    CONFIRMED --> NEEDS_ASSISTANT: Staff requests assistant or substitute
    NEEDS_ASSISTANT --> CONFIRMED: Coach joins / Admin assigns coverage
    CONFIRMED --> IN_PROGRESS: Sheet opened or QR generated on session date
    IN_PROGRESS --> COMPLETED: Session ended & attendance finalized
    CONFIRMED --> CANCELED: Staff cancels (override-protected, no ABSENT rows)
    NEEDS_ASSISTANT --> CANCELED: Staff cancels
```

---

## 1.3 Granular Selectable Proposals (`TB-SC-01` .. `TB-SC-07`)

### `TB-SC-01` — Unified Session Creation Engine & 1-to-Many Class Schedules

- **Problem Solved**: Eliminates conflicting rules across Class creation, Weekly Schedules, and Ad-hoc sessions, and fixes the 1-to-1 `updateOrCreate(['group_id' => ...])` overwrite in [GroupController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/GroupController.php#L425-L426).
- **Policy Options**:
    - **Option A (Recommended)**: Allow a Class to manage **multiple** `WeeklyTrainingSchedule` slots (e.g., Tuesday + Friday) directly from the Class modal/page, synchronized cleanly with `/training-schedule`.
    - **Option B**: Decouple Class setup (`/admin/classes`: roster, belt, coaches) completely from Schedule creation (`/training-schedule`: days & times) so sessions only originate from `/training-schedule` or `/sessions`.
- **Impacted Files**: [GroupController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/GroupController.php), [WeeklyScheduleController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Training/WeeklyScheduleController.php), [CreateSession.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/CreateSession.php).

```mermaid
flowchart LR
    subgraph Admin_UI["Admin / Coach Entry Points"]
        C1["Class Form (Option A: 1..N weekly slots)"] --> U1["Shared Schedule & Session Validator"]
        W1["Weekly Schedule Form"] --> U1
        S1["Ad-Hoc Session Form"] --> U1
    end

    subgraph Core["Unified Session Engine"]
        U1 --> U2["Normalize session_type, group_id & dedicated_athlete_id"]
        U2 --> U3["Persist WeeklyTrainingSchedule(s) or single TrainingSession"]
        U3 --> E1(("End: Single source of truth"))
    end
```

---

### `TB-SC-02` — Admin Coach Picker & Coach Ad-Hoc Approval Policy

- **Problem Solved**: Pure Admins are blocked from creating ad-hoc sessions (`CreateSession.php:22-26`), cannot pick or change `coach_id` / `coach_ids[]`, and cannot create ad-hoc `private` sessions.
- **Policy Options**:
    - **Option A (Recommended — Direct Confirm)**: Admin picks any active `coach_id` + optional `coach_ids[]`; Coach creates ad-hoc sessions for their own assigned classes/athletes directly as `CONFIRMED`.
    - **Option B (Maker-Checker Approval)**: Coach ad-hoc extra sessions start as `DRAFT` and require Admin approval before appearing to Athletes or opening QR check-in.
- **Impacted Files**: [SessionMutationRules.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Requests/Sessions/Concerns/SessionMutationRules.php), [CreateSession.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/CreateSession.php), [UpdateSession.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/UpdateSession.php), [SessionController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/SessionController.php).

```mermaid
flowchart TD
    subgraph Actor["Admin or Coach"]
        S1(["Start: Create ad-hoc session"]) --> T1["POST /sessions with coach_id, coach_ids, session_type, dedicated_athlete_id"]
    end

    subgraph Engine["CreateSession Action"]
        T1 --> G1{"Actor is Admin?"}
        G1 -->|Yes| T2["Validate selected coach_id & group/private scope"]
        G1 -->|No (Coach)| T3["Bind coach_id to actor & verify assigned class/athlete"]
        T2 --> T4["Create CONFIRMED TrainingSession & sync coaches"]
        T3 --> G2{"Policy Option?"}
        G2 -->|Option A: Direct| T4
        G2 -->|Option B: Approval| T5["Create DRAFT session & notify Admin for approval"]
        T4 --> E1(("End: Session live"))
        T5 --> E2(("End: Pending Admin approval"))
    end
```

---

### `TB-SC-03` — Override-Safe `00:15` Session Generator & Holiday Blackout Calendar

- **Problem Solved**: Stops the nightly `00:15` cron from restoring deleted sessions, reverting `CANCELED` / `NEEDS_ASSISTANT` statuses to `CONFIRMED`, or detaching volunteer coaches, and prevents generating sessions on dojo holidays.
- **Policy Options**: Standard behavior (no split needed); adds an explicit **"Reset from Template"** Admin action if an override should be reverted.
- **Impacted Files**: [GenerateWeeklyTrainingSessions.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/GenerateWeeklyTrainingSessions.php), new `training_holidays` table/UI, `training_sessions.is_manually_overridden` column.

```mermaid
flowchart TD
    subgraph Admin["Admin"]
        S1(["Start: Set holidays / cancel date"]) --> T1["Save training_holidays date (global or branch)"]
        T2["Edit or cancel single future session -> set is_manually_overridden = true"]
    end

    subgraph Scheduler["00:15 Cron (GenerateWeeklyTrainingSessions)"]
        TM1(["Timer: 00:15"]) --> T3["Iterate active schedules & dates (next 14 days)"]
        T3 --> G1{"Date in training_holidays?"}
        G1 -->|Yes| T4["Skip creation (or soft-cancel unstarted auto session)"]
        G1 -->|No| G2{"Existing row found (including trashed)?"}
        G2 -->|No| T5["Create CONFIRMED session & attach schedule coaches"]
        G2 -->|Yes & trashed| T6["Keep deleted (do NOT restore)"]
        G2 -->|Yes & overridden| T7["Keep manual status, time & coaches untouched"]
        G2 -->|Yes & not overridden| T8["Refresh template fields & syncWithoutDetaching coaches"]
        T4 --> E1(("End: Day skipped"))
        T6 --> E2(("End: Deletion preserved"))
        T7 --> E3(("End: Override preserved"))
        T8 --> E4(("End: Template synced"))
    end
```

---

### `TB-SC-04` — Interval Time-Overlap Conflict Detection

- **Problem Solved**: Replaces exact-match-only duplicate checks (`WeeklyScheduleController:332-352`) with real interval overlap detection (`existing.start_time < new.end_time AND existing.end_time > new.start_time`, ignoring `CANCELED` and soft-deleted rows).
- **Policy Options**:
    - **Option A (Recommended)**: Hard-block overlapping sessions for the **same Coach** or **same Class / Dedicated Athlete**, while allowing concurrent sessions at the **same Branch** (multi-mat dojo) with a non-blocking UI warning.
    - **Option B**: Hard-block any overlapping time slot at the **same Branch** regardless of coach or class.
- **Impacted Files**: [WeeklyScheduleController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Training/WeeklyScheduleController.php), [CreateSession.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/CreateSession.php), [UpdateSession.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/UpdateSession.php).

```mermaid
flowchart TD
    subgraph Engine["Schedule / Session Overlap Guard"]
        S1(["Start: Validate time window"]) --> T1["Query active non-canceled rows where start < new_end AND end > new_start"]
        T1 --> G1{"Same Coach or same Class/Athlete conflict?"}
        G1 -->|Yes| E1(("End: 422 Hard conflict blocked"))
        G1 -->|No| G2{"Same Branch time overlap?"}
        G2 -->|No| E2(("End: Proceed to save"))
        G2 -->|Yes & Option B| E1
        G2 -->|Yes & Option A| T2["Attach non-blocking mat-overlap warning & save"]
        T2 --> E2
    end
```

---

### `TB-SC-05` — Just-In-Time Attendance Initialization & Real-History Edit Lock

- **Problem Solved**: Eliminates pre-created `ABSENT` rows that lock newly created sessions from editing ([UpdateSession.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/UpdateSession.php#L50-L96)), omits mid-week athlete roster drift, and leaves `ABSENT` rows on `CANCELED` sessions.
- **Impacted Files**: [CreateSession.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/CreateSession.php), [GenerateWeeklyTrainingSessions.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/GenerateWeeklyTrainingSessions.php), [UpdateSession.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/UpdateSession.php), [InitializeSessionAttendance.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Attendance/InitializeSessionAttendance.php).

```mermaid
flowchart TD
    subgraph Creation["Session Creation / Update"]
        S1(["Start: Save session"]) --> T1["Save TrainingSession WITHOUT creating ABSENT rows"]
        T2["UpdateSession checks real history: checked_in_at, status != ABSENT, notes, or CoachAttendance"]
        G1{"Real attendance history exists?"} -->|Yes| E1(("End: 422 Lock date/branch/group/time"))
        G1 -->|No| T3["Allow editing date, time, branch & group freely"]
    end

    subgraph Execution["Session Day (Sheet / QR / Cancel)"]
        S2(["Start: Staff opens sheet or QR"]) --> T4["Run InitializeSessionAttendance for current active roster"]
        T4 --> E2(("End: Up-to-date roster sheet ready"))
        S3(["Start: Session set to CANCELED"]) --> T5["Delete unrecorded ABSENT rows for session"]
        T5 --> E3(("End: Clean cancellation"))
    end
```

---

### `TB-SC-06` — Structured Assistant vs. Substitute Coach Coverage (`NEEDS_ASSISTANT`)

- **Problem Solved**: Currently `POST /sessions/{session}/join` attaches a coach without changing `NEEDS_ASSISTANT` to `CONFIRMED`, and has no distinction between needing an extra assistant vs. replacing an absent primary coach.
- **Impacted Files**: [SessionController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/SessionController.php#L184-L205), [SessionVisibilityService.php](file:///home/arch13/code/laravel/RF_IS/app/Services/SessionVisibilityService.php#L180-L205).

```mermaid
flowchart TD
    subgraph Primary["Primary Coach / Admin"]
        S1(["Start: Request coverage"]) --> G1{"Coverage type?"}
        G1 -->|Need Assistant| T1["Set status = NEEDS_ASSISTANT & open assistant slot"]
        G1 -->|Need Substitute| T2["Set status = NEEDS_ASSISTANT & flag substitute_requested"]
    end

    subgraph Volunteer["Available Coach"]
        T1 -.->|Notify coaches| T3["Click Join Assistant on /sessions"]
        T2 -.->|Notify coaches| T4["Click Accept Substitute on /sessions"]
    end

    subgraph System["System"]
        T3 --> T5["Attach to assignedCoaches & flip status -> CONFIRMED"]
        T4 --> T6["Reassign primary coach_id, mark is_manually_overridden & flip -> CONFIRMED"]
        T5 --> E1(("End: Assistant coverage confirmed"))
        T6 --> E2(("End: Substitute assigned"))
    end
```

---

### `TB-SC-07` — Athlete Dated-Session Calendar & Cancellation/Reschedule Alerts

- **Problem Solved**: Athletes are currently blocked from `/sessions` ([web.php](file:///home/arch13/code/laravel/RF_IS/routes/web.php#L74)) and cannot see one-day classes, time changes, or single-date cancellations.
- **Impacted Files**: [SessionController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/SessionController.php), [SessionVisibilityService.php](file:///home/arch13/code/laravel/RF_IS/app/Services/SessionVisibilityService.php), [SessionEligibilityService.php](file:///home/arch13/code/laravel/RF_IS/app/Services/SessionEligibilityService.php).

```mermaid
flowchart TD
    subgraph Staff["Admin / Coach"]
        S1(["Start: Cancel or reschedule session"]) --> T1["Update TrainingSession date, time, or status = CANCELED"]
    end

    subgraph System["System"]
        T1 --> T2["Resolve eligible athletes via SessionEligibilityService"]
        T2 --> T3["Dispatch In-App / Email / WhatsApp alert to affected athletes"]
    end

    subgraph Athlete["Athlete"]
        S2(["Start: Check upcoming training"]) --> T4["Open Athlete Sessions Calendar (scoped to eligible sessions)"]
        T3 -.-> T4
        T4 --> E1(("End: Athlete sees confirmed, changed & canceled dates"))
    end
```

---

# Part II: Selectable To-Be BPMN Flows for Connected Modules

## 2.1 Attendance & QR Check-In (`TB-AT-01`, `TB-AT-02`, `TB-AT-03`)

- **`TB-AT-01` (Branch GPS Geofence Validation)**: Enforce Branch `latitude`, `longitude`, and `attendance_radius_meters` on QR scan ([RecordQrAttendanceRequest.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Requests/Attendance/RecordQrAttendanceRequest.php)).
    - **Option A**: Hard-block check-in if distance exceeds radius (or GPS permission denied).
    - **Option B (Recommended)**: Allow check-in with `location_warning = true` + recorded distance when outside radius/GPS unavailable, flagging the row for Coach review.
- **`TB-AT-02` (QR Auto-Expiry & Auto-`LATE` Threshold)**: Set `attendance_closes_at` TTL when generating QR ([GenerateSessionAttendanceQr.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Attendance/GenerateSessionAttendanceQr.php#L22)); mark scans after `start_time + grace_minutes` as `LATE` instead of `PRESENT`.
- **`TB-AT-03` (Athlete Excuse Request Flow)**: Athletes submit `EXCUSED` (`Izin`/`Sakit`) requests before/on session date for Coach approval.

```mermaid
flowchart TD
    subgraph Staff["Admin / Coach"]
        S1(["Start: Open QR"]) --> T1["POST /sessions/id/attendance-qr with optional TTL minutes"]
        T2["Review Athlete Excuse Requests & Flagged Scans"]
    end

    subgraph Athlete["Athlete"]
        T3["Scan QR + send browser GPS lat/lng"]
        S2(["Start: Cannot attend"]) --> T4["Submit Excused request with reason & optional file"]
    end

    subgraph System["System"]
        T1 --> T5["Save hashed token, attendance_opens_at=now & attendance_closes_at=TTL"]
        T3 --> G1{"Token active, eligible & within closes_at?"}
        G1 -->|No| E1(("End: 422 Denied / Expired"))
        G1 -->|Yes| G2{"GPS within Branch radius?"}
        G2 -->|No & Option A| E1
        G2 -->|No & Option B| T6["Mark scan flagged_out_of_range for review"]
        G2 -->|Yes| T7["Determine PRESENT vs LATE from start_time + grace_minutes"]
        T6 --> T7
        T7 --> E2(("End: Attendance recorded"))
        T4 --> T8["Create pending excuse & notify Coach"]
        T8 --> T2
        T2 --> E3(("End: EXCUSED approved or rejected"))
    end
```

---

## 2.2 Coach Teaching Check-In & Payroll (`TB-PR-01`, `TB-PR-02`)

- **`TB-PR-01` (Coach Check-In Grace Window & Sheet Auto-Prompt)**: Extend `coachSessionIsOpen()` ([AttendanceController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/AttendanceController.php#L342-L346)) with a configurable grace window (e.g., `+24h` after session end) and prompt Coach to check in when opening the session sheet/QR.
- **`TB-PR-02` (Contract Rate Card & `DRAFT -> APPROVED -> PAID` Payroll)**: Store default rate/basis & bank info on `Coach`; split [AdminPayrollController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/AdminPayrollController.php#L202-L250) into `DRAFT` calculation -> `APPROVED` -> `PAID` with transfer receipt upload and recalculation support.

```mermaid
flowchart TD
    subgraph Coach["Coach"]
        S1(["Start: Teach session"]) --> T1["Open QR / Sheet or /attendance?mode=coach"]
        T1 --> T2["1-click Coach Check-In (allowed up to +24h grace)"]
        T8["View approved/paid payroll slip & transfer proof on /payments"]
    end

    subgraph Admin["Admin"]
        S2(["Start: Monthly payroll"]) --> T3["Generate DRAFT payroll batch using Coach contract rate card"]
        T3 --> T4["Review/recalculate units & approve slip (APPROVED)"]
        T4 --> T5["Upload transfer proof & mark PAID"]
    end

    subgraph System["System"]
        T2 --> T6["Record CoachAttendance TEACH"]
        T6 -.-> T3
        T5 --> T7["Set Payment COMPLETED, store proof_path & notify Coach"]
        T7 -.-> T8
        T8 --> E1(("End: Auditable payroll settled"))
    end
```

---

## 2.3 Billing Cron, Multi-Bill Settlement & Notifications (`TB-FN-01`, `TB-FN-02`, `TB-FN-03`)

- **`TB-FN-01` (Resilient Monthly Tuition Cron)**: Replace the fragile exact-minute `$now->format('H:i') === $scheduledTime` check ([GenerateMonthlyTuitionBills.php](file:///home/arch13/code/laravel/RF_IS/app/Console/Commands/GenerateMonthlyTuitionBills.php#L37)) with `now >= scheduledAt` + `last_generated_period` guard and write an `ActivityLog` entry for CLI runs.
- **`TB-FN-02` (Multi-Invoice Settlement)**:
    - **Option A**: Allow Athlete to select multiple open bills and upload one combined transfer receipt (`batch_id`), letting Admin approve/allocate across the batch in one click.
    - **Option B**: Integrate a Payment Gateway (Dynamic QRIS / Virtual Account) with signed webhook auto-settlement.
- **`TB-FN-03` (Automated Billing & Proof Notifications)**: Trigger Email / In-App / WhatsApp notifications to Athlete & Guardian contact when invoices are issued, approaching due date, or when proof is approved/rejected.

```mermaid
flowchart TD
    subgraph Scheduler["System / Scheduler"]
        TM1(["Timer: Every minute"]) --> G1{"is_active & now >= scheduledAt & period not yet marked?"}
        G1 -->|No| E1(("End: Skip"))
        G1 -->|Yes| T1["Generate monthly bills idempotently, update last_generated_period & log"]
    end

    subgraph Athlete["Athlete / Guardian"]
        T1 -.->|TB-FN-03 Alert| T2["Open /payments & select 1..N open bills"]
        T2 --> G2{"Payment mode?"}
        G2 -->|Option A: Manual Batch| T3["Upload 1 combined proof for selected bills"]
        G2 -->|Option B: Gateway| T4["Pay Dynamic QRIS / VA"]
    end

    subgraph Admin_System["Admin & Payment Processor"]
        T3 --> T5["Admin approves batch -> allocate across invoices"]
        T4 --> T6["Gateway signed webhook verifies & settles"]
        T5 --> T7["Update Payments, log transactions & send receipt/rejection alert"]
        T6 --> T7
        T7 --> E2(("End: Invoices settled"))
    end
```

---

## 2.4 Championships & Achievements (`TB-CH-01`, `TB-CH-02`, `TB-CH-03`)

- **`TB-CH-01` (Auto-Confirm Registration on Payment Settlement)**: When a `CHAMPIONSHIP` `Payment` reaches `remaining_amount <= 0` (via [ReviewPaymentProof.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Payments/ReviewPaymentProof.php) or [ChampionshipPaymentController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/ChampionshipPaymentController.php)) or when `entry_fee == 0`, promote `EventRegistration.status` from `PENDING` to `CONFIRMED`.
- **`TB-CH-02` (Medal-Only Auto-Achievements)**: In [ChampionshipController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/ChampionshipController.php#L394-L408), only `updateOrCreate` `UserAchievement` when `medal` is `GOLD`, `SILVER`, or `BRONZE` (and delete the auto-achievement if corrected to `NONE`).
- **`TB-CH-03` (Multi-Category Entry & Managed Payment Default)**: Key uniqueness on `(event_id, athlete_id, category)` so one athlete can compete in multiple categories (e.g., `KYORUGI` + `POOMSAE`), and default `create_payment = true` when `entry_fee > 0` on staff-managed registrations.

```mermaid
flowchart TD
    subgraph Athlete_Staff["Athlete / Staff"]
        S1(["Start: Register for event"]) --> T1["Submit registration with category"]
        T6["Admin/Coach records match result (GOLD/SILVER/BRONZE/NONE)"]
    end

    subgraph System["System"]
        T1 --> G1{"Unique on event_id + athlete_id + category & slots open?"}
        G1 -->|No| E1(("End: 422 Denied"))
        G1 -->|Yes| G2{"entry_fee > 0?"}
        G2 -->|No| T2["Create EventRegistration status = CONFIRMED"]
        G2 -->|Yes| T3["Create PENDING registration & CHAMPIONSHIP Payment"]
        T3 --> T4["Payment settled via proof approval or Admin"]
        T4 --> T5["Auto-promote EventRegistration.status = CONFIRMED"]
        T6 --> G3{"medal in GOLD, SILVER, BRONZE?"}
        G3 -->|Yes| T7["updateOrCreate UserAchievement (is_auto_recorded = true)"]
        G3 -->|No (NONE)| T8["Delete any auto-recorded UserAchievement for registration"]
        T7 --> E2(("End: Result & medal synced"))
        T8 --> E2
    end
```

---

## 2.5 Identity, Onboarding & Platform Hygiene (`TB-ID-01`, `TB-ID-02`, `TB-ID-03`)

- **`TB-ID-01` (Auto-Provision `Athlete` Row & Flexible `invited` Transitions)**: Make `syncAthleteProfile()` in [UserRoleManagementService.php](file:///home/arch13/code/laravel/RF_IS/app/Services/UserRoleManagementService.php#L75-L92) auto-create a base `Athlete` record (mirroring `Coach`), and allow Admins to manually activate or suspend an `invited` account if email delivery fails.
- **`TB-ID-02` (Unified Athlete Onboarding Wizard)**: Combine account creation, profile details, branch/group/belt assignment, and guardian fields into a single transactional workflow instead of 4 separate forms.
- **`TB-ID-03` (Architecture & Hygiene)**: Move `admin/payroll*` and `championships/{event}/participants` out of [settings.php](file:///home/arch13/code/laravel/RF_IS/routes/settings.php#L30-L37) and `accounts/{user}/status` out of [admin-data-export.php](file:///home/arch13/code/laravel/RF_IS/routes/admin-data-export.php#L11-L12) into `routes/web.php`, unify `TrainingGroup` vs `TrainingClass` naming, return explicit validation errors instead of silent Branch `is_active = false` downgrades, and queue heavy Excel/ZIP exports.

```mermaid
flowchart TD
    subgraph Admin["Admin"]
        S1(["Start: Onboard athlete"]) --> T1["Submit unified Onboarding Wizard (Account + Branch/Group + Guardian)"]
        T2["Optional: Manually activate/suspend stuck invited user"]
        T3["Request large Excel / Photo ZIP export"]
    end

    subgraph System["System"]
        T1 --> T4["DB Transaction: Create User, Roles, UserProfile & Athlete row + MemberNumber"]
        T4 --> T5["Send single invitation email if status = invited"]
        T2 --> T6["Transition invited -> active/suspended & revoke unused token"]
        T3 --> T7["Dispatch queued export job & notify Admin when download ready"]
        T5 --> E1(("End: Athlete immediately ready for sessions, QR & billing"))
        T6 --> E2(("End: Status updated"))
        T7 --> E3(("End: Async export ready"))
    end
```
