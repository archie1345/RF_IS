# RF_IS — As-Is BPMN Feature Flows & Improvement Analysis

This document models the **current ("As-Is") end-to-end business processes** implemented in **RF_IS** using **BPMN-style Mermaid swimlane diagrams**, state lifecycle diagrams, verified codebase entry points, and actionable **improvement findings** per feature.

> [!NOTE]
> All flows, route names, controller actions, authorization boundaries, and scheduled jobs below are derived directly from the active Laravel + Inertia/Vue codebase (`routes/`, `app/Http/Controllers/`, `app/Actions/`, `app/Services/`, and `app/Policies/`).

---

## 0. Executive Overview & BPMN Legend

### 0.1 BPMN Notation Used in This Document

| Symbol / Syntax            | BPMN Element                | Meaning in Diagrams                                                                                                      |
| -------------------------- | --------------------------- | ------------------------------------------------------------------------------------------------------------------------ |
| `subgraph Actor` ... `end` | **Pool / Swimlane**         | Organizational actor or automated system owning the task (`Guest`, `Athlete`, `Coach`, `Admin`, `System / Scheduler`)    |
| `S1(["Start: ..."])`       | **Start Event**             | Human or HTTP request trigger initiating the workflow                                                                    |
| `TM1(["Timer: ..."])`      | **Timer Start Event**       | Scheduled Laravel Artisan cron job in [console.php](file:///home/arch13/code/laravel/RF_IS/routes/console.php#L224-L226) |
| `T1["Action description"]` | **Task / Activity**         | Controller action, service call, DB transaction, or UI interaction                                                       |
| `G1{"Condition?"}`         | **Exclusive Gateway (XOR)** | Branching business rule or authorization check                                                                           |
| `E1(("End: ..."))`         | **End Event**               | Terminal state, persisted record, or error/abort boundary                                                                |

### 0.2 Actor & Role Model

RF_IS supports three cumulative roles managed by [RoleResolver.php](file:///home/arch13/code/laravel/RF_IS/app/Support/RoleResolver.php): `admin`, `coach`, and `athlete`.

- A single `User` may hold **multiple roles** simultaneously via `user_role_assignments` (e.g., an athlete who also coaches).
- Attendance (`/attendance?mode=...`) and Payments (`/payments?mode=...`) provide a **stateless `?mode=` presentation switcher** via `RoleResolver::viewRoleFor()`.
- **No separate Parent/Guardian login exists**; guardian name, phone, and relation are stored as contact fields on the `Athlete` record.

### 0.3 Master End-to-End Value Chain

```mermaid
flowchart LR
    P1["1. Accounts & Invitations"] --> P2["2. Profiles & Athlete Roster"]
    P2 --> P3["3. Branches, Groups & Classes"]
    P3 --> P4["4. Weekly Schedules & 00:15 Auto-Sessions"]
    P4 --> P5["5. Ad-Hoc Sessions & Coach Join"]
    P5 --> P6["6. Athlete QR & Manual Attendance"]
    P5 --> P7["7. Coach Teaching Check-In & Reports"]
    P7 --> P10["10. Coach Payroll Issuance"]
    P2 --> P8["8. Billing Rules & Monthly Tuition Cron"]
    P8 --> P9["9. QRIS, Proof Review & Ledger"]
    P2 --> P11["11. Championships, Settlement & Results"]
    P11 --> P9
    P11 --> P12["12. Dashboard, Announcements, Exports & Audit"]
    P6 --> P12
    P9 --> P12
```

---

## 1. Identity, Account Creation, Invitations & Lifecycle

| Aspect                | As-Is Implementation                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| --------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Trigger / Start**   | Admin submits account creation form, lifecycle update, or Guest opens `/invitations/{token}`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                     |
| **Swimlane Actors**   | `Admin`, `Guest`, `System`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       |
| **Key Models**        | `User`, `UserRoleAssignment`, `UserInvitation`, `Athlete`, `Coach`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               |
| **Main Entry Points** | [auth.php](file:///home/arch13/code/laravel/RF_IS/routes/auth.php), [admin-data-export.php](file:///home/arch13/code/laravel/RF_IS/routes/admin-data-export.php#L11-L12), [AdminAccountController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/AdminAccountController.php#L23-L202), [AdminAccountLifecycleController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/AdminAccountLifecycleController.php#L19-L145), [InvitationController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Auth/InvitationController.php#L17-L59), [UserRoleManagementService.php](file:///home/arch13/code/laravel/RF_IS/app/Services/UserRoleManagementService.php#L16-L140) |
| **End States**        | Active account, Invited pending token, Suspended account, Soft-deleted, or Hard-deleted                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          |

### As-Is BPMN Flow: Account Provisioning & Invitation Acceptance

```mermaid
flowchart TD
    subgraph Admin["Admin"]
        S1(["Start: Create user account"]) --> T1["POST /admin/accounts with name, email, roles, status"]
        T9["POST /admin/accounts/user/invitation to resend invite"]
        T10["PUT /admin/accounts/user/status or DELETE /admin/accounts/user"]
    end

    subgraph System["System (Laravel Backend)"]
        T1 --> G1{"Account status = invited?"}
        G1 -->|Yes| T2["Create User with random 40-char password & sync roles"]
        G1 -->|No| T3["Create User with admin password & sync roles"]
        T2 --> T4["syncCoachProfile creates Coach; syncAthleteProfile only restores trashed"]
        T3 --> T4
        T4 --> T5["Create SHA-256 UserInvitation token & send email"]
        T4 --> E1(("End: Account active or suspended"))
        T5 --> E2(("End: Invitation emailed"))
        T9 --> G2{"User status is invited?"}
        G2 -->|Yes| T11["Regenerate token & resend invitation email"]
        G2 -->|No| E3(("End: 422 error"))
        T10 --> T12["AdminAccountSafetyService check & update status or soft-delete"]
    end

    subgraph Guest["Guest (Invited User)"]
        T5 -.->|Email link| T6["GET /invitations/token"]
        T6 --> G3{"Token valid & not expired?"}
        G3 -->|No| E4(("End: Redirect to login with error"))
        G3 -->|Yes| T7["Submit password on POST /invitations/token"]
        T7 --> T8["Activate User, clear token, Auth::login & redirect dashboard"]
        T8 --> E5(("End: Active session"))
    end
```

### Account Status Lifecycle

```mermaid
stateDiagram-v2
    [*] --> invited: Admin creates invited account
    [*] --> active: Admin creates active account
    [*] --> suspended: Admin creates suspended account
    invited --> active: Guest accepts token & sets password
    active --> suspended: Admin suspends account
    suspended --> active: Admin activates account
    active --> soft_deleted: Admin soft-deletes
    suspended --> soft_deleted: Admin soft-deletes
    invited --> soft_deleted: Admin soft-deletes
    soft_deleted --> active: Admin restores
    soft_deleted --> permanently_deleted: Admin force-deletes
```

### As-Is Business Rules

- **Public self-registration is disabled**; only Admins can create accounts.
- `UserRoleManagementService::syncRoles()` writes `user_role_assignments` and keeps `users.role` set to the highest-privilege assigned role (`admin > coach > athlete`).
- `AdminAccountSafetyService` guards against an Admin suspending, demoting, or deleting their own account or the last active Admin.
- Permanent deletion (`DELETE /admin/accounts/{id}/hard-delete`) is only allowed if the user is already soft-deleted (`$user->trashed()`).

### What Needs to Be Improved

1. **Asymmetric Athlete Profile Creation (High Impact)**: In [UserRoleManagementService.php](file:///home/arch13/code/laravel/RF_IS/app/Services/UserRoleManagementService.php#L75-L120), `syncCoachProfile()` auto-creates a `Coach` record immediately when the `coach` role is assigned, whereas `syncAthleteProfile()` only restores a trashed `Athlete` row and **never creates a new `Athlete` row**. Newly invited or created athletes have `hasRole('athlete') === true` with `athleteProfile === null`, which blocks QR attendance check-in and championship self-registration until an admin separately upserts an athlete record.
2. **Dead-End `invited` Status Transition**: [AdminAccountController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/AdminAccountController.php#L99-L118) sets `$allowed[User::ACCOUNT_STATUS_INVITED] = []`. If an invitation email fails or a user prefers manual password provisioning, an Admin cannot activate or suspend an `invited` account without deleting and recreating it.
3. **Route Dispersion**: `PUT /admin/accounts/{user}/status` is registered in [admin-data-export.php](file:///home/arch13/code/laravel/RF_IS/routes/admin-data-export.php#L11-L12) rather than alongside the rest of `/admin/accounts` in `routes/web.php`.

---

## 2. User Profiles, Athlete Roster, Guardian Contacts & Self-Service Settings

| Aspect                | As-Is Implementation                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                   |
| --------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Trigger / Start**   | Admin opens `/users` roster, Staff edits `/users/{user}`, or User opens `/settings/*`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  |
| **Swimlane Actors**   | `Admin`, `Coach`, `Athlete / Self`, `System`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                           |
| **Key Models**        | `User`, `UserProfile`, `Athlete`, `Coach`, `UserCertification`, `UserAchievement`, `UserFile`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          |
| **Main Entry Points** | [UserDirectoryController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/UserDirectoryController.php), [ProfileAccessController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/ProfileAccessController.php#L28-L80), [ProfileController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Settings/ProfileController.php), [UserCertificationController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Profiles/UserCertificationController.php), [UserFileController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/UserFileController.php), [settings.php](file:///home/arch13/code/laravel/RF_IS/routes/settings.php#L12-L53) |
| **End States**        | Updated profile/athlete/coach records, private certification/achievement files stored, or account deleted                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              |

### As-Is BPMN Flow: Profile, Roster & File Access

```mermaid
flowchart TD
    subgraph Admin_Staff["Admin / Authorized Staff"]
        S1(["Start: Manage athlete roster"]) --> T1["GET /users Directory & PUT /athlete/user/id upsert"]
        T2["GET /users/uuid & update account, profile, athlete, coach, certs"]
    end

    subgraph Self["Authenticated User (Self)"]
        S2(["Start: Self-service settings"]) --> T3["GET /settings/profile"]
        T3 --> T4["Update profile details, cropped avatar, athlete/coach profile, or certs"]
        T5["Update password, 2FA, appearance, or GET /locale/id_or_en"]
    end

    subgraph System["System"]
        T1 --> T6["Generate MemberNumber if new athlete & save guardian contact fields"]
        T2 --> G1{"AuthorizesProfileAccess check passed?"}
        G1 -->|No| E1(("End: 403 Forbidden"))
        G1 -->|Yes| T7["Persist updates & log ActivityLogger"]
        T4 --> T8["Store uploaded files on private UserFile disk"]
        T6 --> E2(("End: Roster / Profile saved"))
        T7 --> E2
        T8 --> T9["Serve files only via GET /user-files/id/download with ownership check"]
        T9 --> E3(("End: Authorized file download"))
    end
```

### As-Is Business Rules

- Guardian contact details (`guardian_name`, `guardian_phone`, `guardian_relation`) are stored as fields on `athletes`.
- Uploaded certification and achievement attachments are stored on the private `UserFile::DISK_PRIVATE` disk and downloaded through [UserFileController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/UserFileController.php) with authorization checks.
- Locale switching (`GET /locale/{locale}`) stores `en` or `id` in the HTTP session.

### What Needs to Be Improved

1. **No Guardian/Parent Actor or Automated Notifications**: Parents/guardians of minor athletes have no portal access and receive no automated WhatsApp or email notifications for tuition bills, overdue invoices, or attendance alerts (even though [ChampionshipPaymentController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/ChampionshipPaymentController.php#L18) still carries stale error text mentioning _"Athletes and parents must upload payment proof"_).
2. **Fragmented Multi-Endpoint Onboarding UX**: Completing one athlete's full profile requires hitting up to four separate endpoints/forms across parallel route trees (`/admin/accounts`, `/users/{user}/profile`, `/users/{user}/athlete-profile` or `/athlete/user/{user}`, and `/settings/profile/*`).
3. **Middleware Inconsistency on Settings vs Profile Routes**: In [settings.php](file:///home/arch13/code/laravel/RF_IS/routes/settings.php#L12-L26), `/settings/profile/*` only applies `['auth', 'account.active']` (omitting `verified`), whereas `/users/{user}/*` and `/settings/password` require `verified`.

---

## 3. Training Master Setup (Branches, Training Groups & Classes)

| Aspect                | As-Is Implementation                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                   |
| --------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Trigger / Start**   | Admin configures Branches/Training Groups, or Admin/Coach creates/updates a Class (`Group`)                                                                                                                                                                                                                                                                                                                                                                                                                            |
| **Swimlane Actors**   | `Admin`, `Coach`, `System`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **Key Models**        | `Branch`, `TrainingGroup`, `Group` (`class_groups` table), `WeeklyTrainingSchedule`, `TrainingSession`                                                                                                                                                                                                                                                                                                                                                                                                                 |
| **Main Entry Points** | [BranchController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/BranchController.php#L19-L205), [TrainingGroupController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/TrainingGroupController.php#L20-L186), [GroupController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/GroupController.php#L24-L607), [TrainingClassController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Training/TrainingClassController.php) |
| **End States**        | Active/inactive branch, training group, class, synced 14-day weekly or 1-day sessions, or cascaded deactivation                                                                                                                                                                                                                                                                                                                                                                                                        |

### As-Is BPMN Flow: Master Setup & Cascading Session Sync

```mermaid
flowchart TD
    subgraph Admin["Admin"]
        S1(["Start: Setup training master"]) --> T1["Create/Update Branch via /admin/branches"]
        T2["Create/Update TrainingGroup via /admin/training-groups"]
        T3["Update/Delete Class via PUT/DELETE /admin/groups/id"]
    end

    subgraph Staff["Admin / Coach"]
        S2(["Start: Create training class"]) --> T4["POST /admin/groups with class_type & schedule_mode"]
    end

    subgraph System["System"]
        T1 --> G1{"Has address, city, province & valid lat/lng?"}
        G1 -->|No| T5["Force Branch is_active = false silently"]
        G1 -->|Yes| T6["Save Branch as active with attendance_radius_meters"]
        T4 --> T7["Create Group (class_groups), sync coaches & private athletes"]
        T7 --> G2{"schedule_mode?"}
        G2 -->|one_day| T8["Create/Update 1 TrainingSession & InitializeSessionAttendance"]
        G2 -->|weekly| T9["Upsert WeeklyTrainingSchedule & generate 14-day sessions"]
        T3 --> G3{"Has athletes or historical sessions?"}
        G3 -->|Yes| T10["Deactivate Class & Schedule, soft-delete future sessions"]
        G3 -->|No| T11["Detach pivots, delete Class, Schedule & future sessions"]
        T5 --> E1(("End: Branch saved inactive"))
        T6 --> E2(("End: Branch ready"))
        T8 --> E3(("End: Class & sessions synced"))
        T9 --> E3
        T10 --> E4(("End: Class archived"))
        T11 --> E4
    end
```

### As-Is Business Rules

- Deleting or deactivating a `Branch` or `TrainingGroup` runs `deactivateDependants()`, automatically deactivating dependent classes and weekly schedules and removing future `TrainingSession` rows.
- Deleting a `Group` (class) that already has athletes or historical sessions preserves audit integrity by setting `is_active = false` instead of deleting the record.
- Private classes (`class_type = 'private'`) validate dedicated athletes in `class_group_private_athletes` and do not require a `training_group_id`.

### What Needs to Be Improved

1. **Confusing `Group` vs `TrainingGroup` vs `Class` Terminology**: `TrainingGroup` (athlete category) is rendered at `GET /admin/groups` with mutations at `/admin/training-groups/*`, whereas Training Classes are rendered at `GET /admin/classes` with mutations at `/admin/groups/*` backed by the `Group` model (`class_groups` table). This duality causes high cognitive load for maintainers.
2. **Silent Branch Activation Downgrade**: In [BranchController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/BranchController.php#L149-L161), if a user checks `is_active = true` without complete address/coordinates, the backend silently overrides `is_active` to `false` while still returning the success flash `"Lokasi latihan berhasil dibuat."` instead of returning a validation error.
3. **Asymmetric Coach Permissions on Classes**: Coaches can view `/admin/classes` and create classes (`POST /admin/groups`), yet editing (`PUT /admin/groups/{group}`) and deleting (`DELETE /admin/groups/{group}`) are restricted to `role:admin` ([web.php](file:///home/arch13/code/laravel/RF_IS/routes/web.php#L163-L223)).

---

## 4. Weekly Training Schedules & Automated Session Generation

| Aspect                | As-Is Implementation                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    |
| --------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Trigger / Start**   | Admin/Coach creates or edits a weekly schedule, triggers manual week generation, or daily `00:15` cron fires                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
| **Swimlane Actors**   | `Admin / Coach`, `All Authenticated Users`, `System / Scheduler`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        |
| **Key Models**        | `WeeklyTrainingSchedule`, `TrainingSession`, `Attendance`, `Coach`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      |
| **Main Entry Points** | [WeeklySchedulePageController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Training/WeeklySchedulePageController.php), [WeeklyScheduleController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Training/WeeklyScheduleController.php#L24-L395), [GenerateWeeklyTrainingSessions.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Sessions/GenerateWeeklyTrainingSessions.php#L25-L241), [GenerateWeeklyTrainingSessionsCommand.php](file:///home/arch13/code/laravel/RF_IS/app/Console/Commands/GenerateWeeklyTrainingSessionsCommand.php), [console.php](file:///home/arch13/code/laravel/RF_IS/routes/console.php#L226) |
| **End States**        | Weekly schedule persisted; dated `TrainingSession` rows created/updated/pruned with initialized `Attendance`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |

### As-Is BPMN Flow: Schedule Management & 14-Day Session Generation

```mermaid
flowchart TD
    subgraph Staff["Admin / Coach"]
        S1(["Start: Manage weekly schedule"]) --> T1["POST / PUT / DELETE /training-schedules"]
        S2(["Start: Manual generate week"]) --> T2["POST /admin/schedules/generate-week"]
    end

    subgraph Scheduler["System / Scheduler"]
        TM1(["Timer: Daily at 00:15"]) --> T3["Run sessions:generate-from-weekly --days=14"]
    end

    subgraph System["Session Generator Engine"]
        T1 --> G1{"Scope valid & exact tuple not duplicate?"}
        G1 -->|No| E1(("End: 422 Validation error"))
        G1 -->|Yes| T4["Save WeeklyTrainingSchedule & prune out-of-schedule future sessions"]
        T4 --> T5["GenerateWeeklyTrainingSessions::handle"]
        T2 --> T5
        T3 --> T5
        T5 --> T6["Loop active schedules x matching ISO weekdays"]
        T6 --> G2{"Existing session for schedule + date?"}
        G2 -->|No| T7["Create CONFIRMED TrainingSession & sync coaches"]
        G2 -->|Yes & future| T8["Refresh payload, restore if trashed & sync coaches"]
        G2 -->|Yes & today/past| T9["Skip existing session"]
        T7 --> T10["InitializeSessionAttendance (default ABSENT rows)"]
        T8 --> T10
        T9 --> E2(("End: Generation summary returned"))
        T10 --> E2
    end
```

### As-Is Business Rules

- Coaches creating/updating schedules are automatically scoped to their own `coach_id` and assigned classes/private athletes.
- `GenerateWeeklyTrainingSessions` only updates or deletes **future** sessions (`session_date > today`); today's and past sessions are left untouched to protect historical attendance.

### What Needs to Be Improved

1. **No Overlapping Time-Window Conflict Detection**: `scheduleWindowExists()` in [WeeklyScheduleController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Training/WeeklyScheduleController.php#L332-L352) only rejects **identical** `(branch_id, day_of_week, start_time, end_time, session_type, group_id, dedicated_athlete_id)` tuples. Overlapping slots (e.g., `16:00–18:00` vs `16:30–18:30` for the same coach or group) pass validation silently.
2. **No Holiday / Club Closure Calendar**: The `00:15` scheduler unconditionally generates `CONFIRMED` sessions and `ABSENT` attendance records on public holidays or dojo closures unless schedules are manually deactivated beforehand.
3. **Mid-Week Athlete Assignment Gap**: Because attendance rows are pre-initialized during session generation, an athlete newly assigned to a branch/group mid-week will lack `ABSENT` rows on already-generated future sessions until a coach opens the sheet (`attendanceSheet()`).

---

## 5. Training Session Management & Coach Self-Join

| Aspect                | As-Is Implementation                                                                                                                                                                                                                                                                                                              |
| --------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Trigger / Start**   | Admin/Coach opens `/sessions`, creates/updates an ad-hoc session, or Coach clicks Join on a session                                                                                                                                                                                                                               |
| **Swimlane Actors**   | `Admin`, `Coach`, `System`                                                                                                                                                                                                                                                                                                        |
| **Key Models**        | `TrainingSession`, `Coach`, `Attendance`                                                                                                                                                                                                                                                                                          |
| **Main Entry Points** | [SessionController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/SessionController.php#L42-L205), [SessionVisibilityService.php](file:///home/arch13/code/laravel/RF_IS/app/Services/SessionVisibilityService.php), [SessionPolicy.php](file:///home/arch13/code/laravel/RF_IS/app/Policies/SessionPolicy.php) |
| **End States**        | Session created/updated/canceled/deleted, or Coach added to `assignedCoaches`                                                                                                                                                                                                                                                     |

### As-Is BPMN Flow: Ad-Hoc Session Lifecycle & Coach Join

```mermaid
flowchart TD
    subgraph Staff["Admin / Coach"]
        S1(["Start: Manage sessions"]) --> T1["GET /sessions?visibility=upcoming|archived|all"]
        T1 --> T2["POST /sessions or PUT / DELETE /sessions/id"]
    end

    subgraph Coach["Coach"]
        S2(["Start: Volunteer for session"]) --> T3["POST /sessions/id/join"]
    end

    subgraph System["System (Policy & Actions)"]
        T2 --> G1{"SessionPolicy::update / create?"}
        G1 -->|Denied| E1(("End: 403 Forbidden"))
        G1 -->|Allowed| T4["CreateSession / UpdateSession & InitializeSessionAttendance"]
        T4 --> E2(("End: Session saved & logged"))
        T3 --> G2{"SessionPolicy::join & coachProfile exists?"}
        G2 -->|No| E1
        G2 -->|Yes| T5["syncWithoutDetaching coach_id to training_session_coaches"]
        T5 --> E3(("End: Coach assigned"))
    end
```

### As-Is Business Rules

- Sessions support `DRAFT`, `CONFIRMED`, `NEEDS_ASSISTANT`, and `CANCELED` statuses.
- `SessionController::index()` splits sessions into `upcoming`, `archived` (past date/time), and `all` using backend query scoping (`SessionVisibilityService`).

### What Needs to Be Improved

1. **Athletes Have No Dated Session View or Cancellation Alerts**: `/sessions` is gated behind `role:admin,coach` ([web.php](file:///home/arch13/code/laravel/RF_IS/routes/web.php#L74)). Athletes only see recurring templates on `/training-schedule`, so they cannot see ad-hoc one-day sessions, `NEEDS_ASSISTANT` notes, or single-date `CANCELED` notices in a dedicated calendar/feed.
2. **Stale `ABSENT` Rows on Canceled Sessions**: Canceling a session updates `status` to `CANCELED`, leaving pre-initialized `ABSENT` rows in `athlete_attendance` unless cleaned manually.

---

## 6. Athlete Attendance (Sheet, Manual, Bulk) & QR Check-In

| Aspect                | As-Is Implementation                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         |
| --------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Trigger / Start**   | Staff opens session attendance sheet & generates QR, updates rows manually/bulk, or Athlete scans QR link                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    |
| **Swimlane Actors**   | `Admin / Coach`, `Athlete`, `System`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         |
| **Key Models**        | `TrainingSession`, `Attendance`, `Athlete`, `Branch`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         |
| **Main Entry Points** | [SessionController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/SessionController.php#L207-L310), [SessionAttendanceQrController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/SessionAttendanceQrController.php#L21-L76), [GenerateSessionAttendanceQr.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Attendance/GenerateSessionAttendanceQr.php#L13-L31), [AttendanceScanController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/AttendanceScanController.php#L30-L74), [RecordQrAttendance.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Attendance/RecordQrAttendance.php#L18-L103), [SessionEligibilityService.php](file:///home/arch13/code/laravel/RF_IS/app/Services/SessionEligibilityService.php#L18-L65), [AttendanceController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/AttendanceController.php#L44-L246) |
| **End States**        | Athlete marked `PRESENT` via QR, updated manually/bulk (`PRESENT`/`ABSENT`/`LATE`/`EXCUSED`), or denied                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      |

### As-Is BPMN Flow: QR Check-In & Manual/Bulk Attendance

```mermaid
flowchart TD
    subgraph Staff["Admin / Coach"]
        S1(["Start: Open session sheet"]) --> T1["GET /sessions/id/attendance"]
        T2["POST /sessions/id/attendance-qr to open QR"]
        T3["Manual/Bulk: POST /attendance/manual, PUT /attendance/id, POST /attendance/bulk-update"]
        T4["DELETE /sessions/id/attendance-qr to revoke QR"]
    end

    subgraph Athlete["Athlete (throttled: qr-scan)"]
        T2 -.->|Displays QR URL| T5["Scan QR: GET /attendance/scan/token"]
        T5 --> T6["Confirm check-in: POST /attendance/scan/token"]
    end

    subgraph System["System (Eligibility & Locking)"]
        T1 --> T7["InitializeSessionAttendance creates missing ABSENT rows"]
        T2 --> T8["GenerateSessionAttendanceQr: hash token, opens_at=now, closes_at=null"]
        T6 --> G1{"Session active, not canceled & QR unrevoked?"}
        G1 -->|No| E1(("End: 404 or 422 QR inactive"))
        G1 -->|Yes| G2{"SessionEligibilityService::denialReason = null?"}
        G2 -->|No| E2(("End: 422 Ineligible branch/group/belt"))
        G2 -->|Yes| G3{"Existing row EXCUSED or LATE?"}
        G3 -->|Yes| E3(("End: 422 Locked by staff override"))
        G3 -->|No| T9["Upsert Attendance PRESENT, checked_in_at=now & log"]
        T9 --> E4(("End: Checked in / duplicate-safe"))
        T3 --> T10["Validate & update Attendance statuses in DB transaction"]
        T4 --> T11["Set attendance_qr_revoked_at = now"]
    end
```

### As-Is Business Rules

- `SessionEligibilityService` checks in strict order:
    1. `athlete.branch_id === session.branch_id`
    2. If `group.class_type === 'private'`: athlete must be in `class_group_private_athletes`
    3. If `session.dedicated_athlete_id` is set: athlete must match
    4. If `group.training_group_id` is set: athlete's `training_group_id` must match
    5. Otherwise if `session.group_id` is set: athlete is in the group OR meets `min_belt` via `BeltRank::eligible()`
- `RecordQrAttendance` runs inside `DB::transaction()` with `lockForUpdate()`, preserves staff corrections (`EXCUSED`/`LATE`), and returns idempotent `already_recorded` feedback on repeat scans.

### What Needs to Be Improved

1. **Branch Geofencing Is Configured But Never Enforced (P0 Anti-Fraud Gap)**: [BranchController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/BranchController.php#L145-L148) requires `latitude`, `longitude`, and `attendance_radius_meters` (`20–5000 m`), yet [RecordQrAttendanceRequest.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Requests/Attendance/RecordQrAttendanceRequest.php#L16-L19) has `rules() => []` and `RecordQrAttendance` performs zero geolocation distance validation — allowing athletes to check in remotely via forwarded QR links/screenshots.
2. **QR Codes Never Auto-Expire**: [GenerateSessionAttendanceQr.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Attendance/GenerateSessionAttendanceQr.php#L13-L30) ignores `$validated` and hardcodes `'attendance_closes_at' => null` with a static token. If staff forget to revoke a QR, it remains valid indefinitely.
3. **No Automatic `LATE` Cutoff or Self-Service Excuse Flow**: QR check-ins always mark `PRESENT` regardless of how late the scan occurs relative to `start_time`, and athletes have no in-app form to submit `EXCUSED` leave/sick requests with attachments.

---

## 7. Coach Teaching Attendance & Admin Attendance Reports

| Aspect                | As-Is Implementation                                                                                                                                                                                                                                                                                                                                                                                   |
| --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Trigger / Start**   | Coach clicks check-in on `/attendance?mode=coach`, Staff edits coach attendance on session sheet, or Admin exports reports                                                                                                                                                                                                                                                                             |
| **Swimlane Actors**   | `Coach`, `Admin`, `System`                                                                                                                                                                                                                                                                                                                                                                             |
| **Key Models**        | `CoachAttendance`, `TrainingSession`, `Coach`, `Attendance`                                                                                                                                                                                                                                                                                                                                            |
| **Main Entry Points** | [AttendanceController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/AttendanceController.php#L83-L141), [SessionController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/SessionController.php#L312-L373), [AdminAttendanceReportController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/Features/AdminAttendanceReportController.php) |
| **End States**        | `CoachAttendance` (`TEACH`) recorded/updated/deleted; Excel/CSV attendance reports downloaded                                                                                                                                                                                                                                                                                                          |

### As-Is BPMN Flow: Coach Teaching Check-In & Admin Reporting

```mermaid
flowchart TD
    subgraph Coach["Coach"]
        S1(["Start: Coach check-in"]) --> T1["GET /attendance?mode=coach"]
        T1 --> T2["POST /attendance/coach-sessions/id/attend"]
    end

    subgraph Admin["Admin"]
        S2(["Start: Audit / report attendance"]) --> T3["GET /admin/attendance or /admin/instructor-attendance"]
        T3 --> T4["POST /admin/instructor-attendance/manual or export Excel"]
    end

    subgraph System["System"]
        T2 --> G1{"Assigned coach & status CONFIRMED/NEEDS_ASSISTANT & session_date is today?"}
        G1 -->|No| E1(("End: 403 or validation error"))
        G1 -->|Yes| T5["Upsert CoachAttendance status=TEACH, checked_at=now & log"]
        T5 --> E2(("End: Eligible for Payroll workload"))
        T4 --> T6["Persist manual CoachAttendance or stream Excel export"]
        T6 --> E3(("End: Report / record completed"))
    end
```

### As-Is Business Rules

- Coach self check-in is only open on the exact calendar day of the session (`$session->session_date?->isToday() === true`) for `CONFIRMED` or `NEEDS_ASSISTANT` sessions.
- `CoachAttendance` records with `status = 'TEACH'` and non-null `checked_at` are the authoritative input for Coach Payroll `SESSION` and `HOUR` calculations.

### What Needs to Be Improved

1. **Strict Midnight Cutoff Without Grace Period**: `coachSessionIsOpen()` in [AttendanceController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/AttendanceController.php#L342-L346) locks coaches out at `23:59` of the session date. Late-evening classes or forgotten check-ins require manual Admin intervention, risking silent Payroll undercounting.
2. **No Check-Out or Actual Teaching Duration Tracking**: Payroll `HOUR` mode relies solely on scheduled `start_time` to `end_time`, not actual arrival/departure duration or split co-teaching ratios.

---

## 8. Billing Settings, Scoped Rules, Automated Tuition & Templates

| Aspect                | As-Is Implementation                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
| --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Trigger / Start**   | Admin configures schedule/rules/templates on `/admin/billing-settings`, clicks manual generate, or `everyMinute` scheduler runs                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                 |
| **Swimlane Actors**   | `Admin`, `System / Scheduler`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                   |
| **Key Models**        | `BillingSetting`, `BillingRule`, `Payment`, `InvoiceTemplate`, `MessageTemplate`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                |
| **Main Entry Points** | [BillingSettingsController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/BillingSettingsController.php#L24-L274), [BillingInvoiceGenerator.php](file:///home/arch13/code/laravel/RF_IS/app/Services/BillingInvoiceGenerator.php#L22-L152), [BillingRuleResolver.php](file:///home/arch13/code/laravel/RF_IS/app/Services/BillingRuleResolver.php#L12-L50), [GenerateMonthlyTuitionBills.php](file:///home/arch13/code/laravel/RF_IS/app/Console/Commands/GenerateMonthlyTuitionBills.php#L22-L59), [InvoiceTemplateController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/InvoiceTemplateController.php), [WhatsAppTemplateController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/WhatsAppTemplateController.php), [console.php](file:///home/arch13/code/laravel/RF_IS/routes/console.php#L225) |
| **End States**        | Idempotent `Payment` invoices (`PENDING`) created per active athlete; templates cached/saved                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    |

### As-Is BPMN Flow: Scoped Rule Resolution & Monthly/One-Time Billing

```mermaid
flowchart TD
    subgraph Admin["Admin"]
        S1(["Start: Configure billing"]) --> T1["PATCH /admin/billing-settings/schedule & CRUD /admin/billing-rules"]
        T2["POST /admin/billing-settings/generate-monthly"]
        T3["POST /admin/billing-rules/uuid/generate (ONE_TIME)"]
        T4["Update InvoiceTemplate / QRIS & WhatsApp reminder template"]
    end

    subgraph Scheduler["System / Scheduler"]
        TM1(["Timer: Every minute (withoutOverlapping)"]) --> T5["Run tuition:generate-monthly"]
        T5 --> G1{"is_active & day == invoice_day & H:i == invoice_time?"}
        G1 -->|No| E1(("End: Skip this minute"))
        G1 -->|Yes| T6["BillingInvoiceGenerator::generateMonthly"]
    end

    subgraph Generator["Billing Engine"]
        T2 --> T6
        T6 --> T7["Query active non-deleted Athletes with ACTIVE Users"]
        T7 --> T8["BillingRuleResolver: Branch+Group > Group > Branch > Default"]
        T8 --> T9["firstOrCreate Payment by billing_run_key = MONTHLY:YYYY-MM:athlete"]
        T3 --> T10["Filter scoped active Athletes & firstOrCreate ONE_TIME Payment"]
        T9 --> E2(("End: Return created/skipped counts"))
        T10 --> E2
    end
```

### As-Is Business Rules

- Rule specificity precedence in [BillingRuleResolver.php](file:///home/arch13/code/laravel/RF_IS/app/Services/BillingRuleResolver.php#L27-L36) is strictly: `Branch + Group` (score 3) > `Group only` (score 2) > `Branch only` (score 1) > `BillingSetting.default_amount`.
- Duplicate generation is prevented idempotently using `billing_run_key` (`MONTHLY:{YYYY-MM}:{athlete_id}` or `ONE_TIME:{rule_id}:{YYYY-MM-DD}:{athlete_id}`).

### What Needs to Be Improved

> [!WARNING]
> **P0 Reliability Risk — Exact-Minute Cron Check**: [GenerateMonthlyTuitionBills.php](file:///home/arch13/code/laravel/RF_IS/app/Console/Commands/GenerateMonthlyTuitionBills.php#L37) aborts unless `$now->format('H:i') === $scheduledTime`. If a container restart, deployment, or scheduler hiccup skips that exact 60-second window, monthly tuition invoices are **never generated for the entire month** without manual admin intervention. Because `billing_run_key` already guarantees idempotency, this check should be `>=` scheduled datetime (or track a `last_generated_period`).

1. **Fragile Exact-Minute Trigger**: See warning above.
2. **No Automated Invoice or Reminder Dispatch**: Generating monthly or one-time bills only inserts `Payment` rows; no email, in-app alert, or automated WhatsApp reminder is sent to athletes or guardians (WhatsApp templates are only used for manual click-to-chat).
3. **No Proration, Sibling Discounts, or Pause/Leave Support**: Mid-month joiners receive full monthly tuition, and there is no frozen/leave status to skip billing during injury or absence.

---

## 9. Payment Collection, QRIS / Proof Review & Manual Ledger

| Aspect                | As-Is Implementation                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                   |
| --------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Trigger / Start**   | Athlete views `/payments` or `/payments/qris` and uploads receipt, or Admin records manual payment / reviews proof                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                     |
| **Swimlane Actors**   | `Athlete`, `Admin`, `System`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                           |
| **Key Models**        | `Payment`, `PaymentTransaction`, `InvoiceTemplate`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                     |
| **Main Entry Points** | [PaymentPageController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/PaymentPageController.php), [QrisPaymentPageController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/QrisPaymentPageController.php), [PaymentController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/PaymentController.php#L39-L268), [SubmitPaymentProof.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Payments/SubmitPaymentProof.php#L17-L67), [ReviewPaymentProof.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Payments/ReviewPaymentProof.php#L17-L128), [RecordManualPayment.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Payments/RecordManualPayment.php#L14-L74), [PaymentProofFileController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/PaymentProofFileController.php) |
| **End States**        | `PENDING` (partial/rejected), `COMPLETED` (paid), `FAILED` / `REFUNDED`, or CSV/Invoice export                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         |

### As-Is BPMN Flow: Proof Upload, Admin Review & Manual Payment

```mermaid
flowchart TD
    subgraph Athlete["Athlete"]
        S1(["Start: Pay open bill"]) --> T1["GET /payments or /payments/qris (static QRIS)"]
        T1 --> T2["Transfer externally & POST /payments/id/proof"]
    end

    subgraph Admin["Admin"]
        T3["Inspect private proof: GET /payments/id/proof-file"]
        T3 --> T4["PUT /payments/id/proof-review (APPROVE or REJECT)"]
        S2(["Start: Direct cash/transfer"]) --> T5["POST /payments/id/transactions (RecordManualPayment)"]
    end

    subgraph System["System (Locked Ledger Transactions)"]
        T2 --> G1{"remaining > 0, open status & proof_status != SUBMITTED?"}
        G1 -->|No| E1(("End: 422 Validation error"))
        G1 -->|Yes| T6["Store file on private disk, set PROOF_SUBMITTED & log transaction"]
        T6 -.-> T3
        T4 --> G2{"Decision?"}
        G2 -->|REJECTED| T7["Log TYPE_PROOF_REJECTED & set proof_status = PROOF_REJECTED"]
        G2 -->|APPROVED| T8["Log TYPE_PAYMENT, subtract approved_amount from remaining_amount"]
        T8 --> G3{"remaining_amount <= 0?"}
        G3 -->|Yes| T9["Set status = COMPLETED & proof_status = PROOF_APPROVED"]
        G3 -->|No (Partial)| T10["Keep status = PENDING & reset proof_status = PROOF_NONE"]
        T5 --> G4{"No pending PROOF_SUBMITTED & amount <= remaining?"}
        G4 -->|No| E1
        G4 -->|Yes| T11["Log TYPE_PAYMENT & recalculate paid/remaining/status"]
        T7 --> E2(("End: Proof rejected"))
        T9 --> E3(("End: Bill settled"))
        T10 --> E4(("End: Partial payment recorded"))
        T11 --> E3
    end
```

### Payment & Proof State Lifecycle

```mermaid
stateDiagram-v2
    [*] --> PENDING_NONE: Invoice created
    PENDING_NONE --> PENDING_SUBMITTED: Athlete uploads proof
    PENDING_SUBMITTED --> PENDING_REJECTED: Admin rejects proof
    PENDING_REJECTED --> PENDING_SUBMITTED: Athlete re-uploads proof
    PENDING_SUBMITTED --> COMPLETED_APPROVED: Admin approves full remaining amount
    PENDING_SUBMITTED --> PENDING_NONE: Admin approves partial amount (ready for next installment)
    PENDING_NONE --> COMPLETED_APPROVED: Admin records full manual payment
    PENDING_REJECTED --> COMPLETED_APPROVED: Admin records full manual payment (resets proof_status)
```

### What Needs to Be Improved

1. **Static QRIS & Manual Verification Bottleneck**: There is no payment gateway integration (dynamic QRIS or Virtual Account webhooks). Every transfer requires manual screenshot upload by the athlete and manual review by an Admin.
2. **No Multi-Invoice Checkout / Receipt Batching**: If an athlete pays Monthly Tuition and a Championship fee in a single bank transfer, they must upload the same receipt twice and Admin must manually split `approved_amount` per invoice.
3. **Silent Proof Rejection**: Rejecting a payment proof updates `proof_status` and `proof_notes` in the database without notifying the athlete via email, push, or WhatsApp.

---

## 10. Coach Payroll Estimation & Paid Receipt Issuance

| Aspect                | As-Is Implementation                                                                                                                                                                                                    |
| --------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Trigger / Start**   | Admin opens `/admin/payroll`, selects Coach, Period (`Y-m`), and Basis, then submits slip                                                                                                                               |
| **Swimlane Actors**   | `Admin`, `Coach`, `System`                                                                                                                                                                                              |
| **Key Models**        | `User`, `Coach`, `CoachAttendance`, `Payment` (`bill_kind = 'PAYROLL'`), `PaymentTransaction`                                                                                                                           |
| **Main Entry Points** | [AdminPayrollController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/AdminPayrollController.php#L25-L338), [settings.php](file:///home/arch13/code/laravel/RF_IS/routes/settings.php#L30-L33) |
| **End States**        | Immutable `COMPLETED` payroll `Payment` + `PaymentTransaction` visible to Coach in `/payments`                                                                                                                          |

### As-Is BPMN Flow: Payroll Workload Estimation & Slip Issuance

```mermaid
flowchart TD
    subgraph Admin["Admin"]
        S1(["Start: Run coach payroll"]) --> T1["GET /admin/payroll"]
        T1 --> T2["Select Coach, Period (YYYY-MM) & Basis (SESSION/HOUR/MONTH/FIXED/CUSTOM)"]
        T4["Review units & suggested rate, enter rate/bonus, POST /admin/payroll"]
    end

    subgraph System["System"]
        T2 --> T3["GET /admin/payroll/estimate: aggregate CoachAttendance TEACH rows"]
        T3 --> T4
        T4 --> G1{"1 slip/period not exceeded & units > 0 (for SESSION/HOUR) & total > 0?"}
        G1 -->|No| E1(("End: 422 Validation error"))
        G1 -->|Yes| T5["Lock Coach user & create Payment (PAYROLL, status=COMPLETED, PROOF_APPROVED)"]
        T5 --> T6["Create PaymentTransaction (TYPE_PAYMENT) & log ActivityLogger"]
    end

    subgraph Coach["Coach"]
        T6 -.-> T7["View issued payroll receipt on /payments"]
        T7 --> E2(("End: Receipt available"))
    end
```

### As-Is Business Rules

- Only one `PAYROLL` `Payment` per `(coach, payroll_period)` is allowed.
- For `SESSION` and `HOUR` bases, `units` are server-derived from `CoachAttendance` (`status = 'TEACH'`, `checked_at IS NOT NULL`, excluding `CANCELED` sessions) and cannot be `0`.

### What Needs to Be Improved

1. **No Draft / Approval / Disbursement Workflow or Transfer Proof**: Submitting `POST /admin/payroll` immediately sets `status = COMPLETED` and `proof_status = PROOF_APPROVED` ([AdminPayrollController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/AdminPayrollController.php#L234-L247)). There is no draft review stage, no payout bank-transfer proof upload, and no void/recalculation path if missed `CoachAttendance` rows are corrected afterward.
2. **No Contract Rate Card on `Coach` Model**: `suggestedRate()` guesses the rate by querying the latest historical `Payment` row rather than storing structured per-session/per-hour/monthly contract rates and bank account details on `Coach`.
3. **Misplaced Route Definition**: `admin/payroll*` routes live inside [settings.php](file:///home/arch13/code/laravel/RF_IS/routes/settings.php#L30-L33) rather than `routes/web.php`.

---

## 11. Championships (Events, Registrations, Settlement, Results & Auto-Achievements)

| Aspect                | As-Is Implementation                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         |
| --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Trigger / Start**   | Admin creates event, Athlete/Staff registers participant, Admin settles fee, or Staff records match result                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                   |
| **Swimlane Actors**   | `Admin`, `Coach`, `Athlete`, `System`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        |
| **Key Models**        | `Event`, `EventRegistration`, `EventCoachRegistration`, `Payment`, `UserAchievement`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         |
| **Main Entry Points** | [ChampionshipPageController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/ChampionshipPageController.php), [ChampionshipController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/ChampionshipController.php#L30-L617), [ChampionshipPaymentController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/ChampionshipPaymentController.php), [EventAccessService.php](file:///home/arch13/code/laravel/RF_IS/app/Services/EventAccessService.php), [ChampionshipExportController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/ChampionshipExportController.php), [EventAthletePhotoExportController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/EventAthletePhotoExportController.php), [UserAchievementController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Profiles/UserAchievementController.php), [settings.php](file:///home/arch13/code/laravel/RF_IS/routes/settings.php#L35-L37) |
| **End States**        | Participant registered, entry fee settled, roster/photo ZIP exported, result + auto-achievement saved                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        |

### As-Is BPMN Flow: Event Lifecycle, Registration, Settlement & Results

```mermaid
flowchart TD
    subgraph Admin["Admin"]
        S1(["Start: Create event"]) --> T1["POST /championships/events (SCHEDULED)"]
        T2["Assign coaches: POST /championships/event/coaches"]
        T3["Settle fee: POST /championships/payments/id/settle"]
        T4["Download photos ZIP: GET /championships/event/photos"]
    end

    subgraph Athlete["Athlete"]
        S2(["Start: Self-register"]) --> T5["POST /championships/registrations"]
    end

    subgraph Staff["Admin / Assigned Event Coach"]
        T6["Managed add: POST /championships/event/participants"]
        T7["Export participants: GET /championships/event/export"]
        T8["Record result (ONGOING/COMPLETED): POST .../result"]
    end

    subgraph System["System"]
        T5 --> G1{"SCHEDULED, before deadline, under max_slots & not duplicate?"}
        G1 -->|No| E1(("End: 422 Registration blocked"))
        G1 -->|Yes| T9["Create EventRegistration (PENDING) + CHAMPIONSHIP Payment if fee > 0"]
        T6 --> G2{"Admin or assigned Coach within open rules?"}
        G2 -->|No| E2(("End: 403 / 422 Denied"))
        G2 -->|Yes| T10["Create EventRegistration (PENDING or CONFIRMED) & optional Payment"]
        T3 --> T11["RecordManualPayment updates Payment only (NOT EventRegistration.status)"]
        T8 --> T12["Set EventRegistration.status = CONFIRMED & medal"]
        T12 --> T13["updateOrCreate UserAchievement (is_auto_recorded = true)"]
        T13 --> E3(("End: Result & Achievement recorded"))
    end
```

### Event & Registration State Lifecycle

```mermaid
stateDiagram-v2
    [*] --> SCHEDULED: Admin creates Event
    SCHEDULED --> ONGOING: Admin updates status
    ONGOING --> COMPLETED: Admin updates status
    SCHEDULED --> CANCELED: Admin cancels
    note right of SCHEDULED
        Registrations start as PENDING.
        Settling Payment does NOT promote to CONFIRMED.
        Only recordResult() sets CONFIRMED.
    end note
```

### As-Is Business Rules

- Coaches can only manage registrations, exports, and results for an `Event` if they are assigned to it via `EventCoachRegistration` ([EventAccessService.php](file:///home/arch13/code/laravel/RF_IS/app/Services/EventAccessService.php#L10-L32)).
- Deleting an `EventRegistration` is blocked if its linked `CHAMPIONSHIP` `Payment` has any transactions, paid amount, or uploaded proof.
- Auto-recorded achievements (`is_auto_recorded = true`) cannot be edited or deleted via `UserAchievementController` (`abort_if(403)`).

### What Needs to Be Improved

1. **Disconnected Payment Settlement vs Registration Confirmation (P0 Integrity Gap)**: When an Athlete pays a championship entry fee (via proof approval or [ChampionshipPaymentController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/ChampionshipPaymentController.php)), `Payment.status` becomes `COMPLETED` **without updating `EventRegistration.status` from `PENDING` to `CONFIRMED`**. Paid participants remain stuck in `PENDING` until post-event results are entered!
2. **`medal = 'NONE'` Pollutes `UserAchievement`**: In [ChampionshipController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/ChampionshipController.php#L394-L408), `recordResult()` calls `UserAchievement::updateOrCreate()` even when `medal === 'NONE'`, creating permanent, uneditable non-medal entries on the athlete's achievements page.
3. **Single-Category-Per-Event Restriction**: `ensureRegistrationAvailable()` ([lines 461-468](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/ChampionshipController.php#L461-L468)) enforces uniqueness on `(event_id, athlete_id)`, preventing one athlete from entering both `KYORUGI` and `POOMSAE` in the same championship.
4. **Managed Registration Defaults & Route Placement**: `storeManagedRegistration()` defaults `create_payment` to `false` ([line 227](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/ChampionshipController.php#L227)) and is registered in [settings.php](file:///home/arch13/code/laravel/RF_IS/routes/settings.php#L35-L37) instead of `routes/web.php`. Also, `storeCoachRegistration()` requires `eventAccess->canManage()` for coaches, preventing unassigned coaches from self-registering to an event.

---

## 12. Announcements, Multi-Role Dashboard, Data Export & Activity Audit

| Aspect                | As-Is Implementation                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                 |
| --------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Trigger / Start**   | User opens `/dashboard` or `/announcements`, Admin publishes/exports data, or `02:00` prune job fires                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                |
| **Swimlane Actors**   | `All Authenticated Users`, `Admin`, `System / Scheduler`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **Key Models**        | `Announcement`, `ActivityLog`, `Event`, `Attendance`, `Payment`, `Athlete`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                           |
| **Main Entry Points** | [AnnouncementController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/AnnouncementController.php#L18-L168), [DashboardController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/DashboardController.php#L30-L334), [AdminDataExportController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/AdminDataExportController.php), [AdminDataExportService.php](file:///home/arch13/code/laravel/RF_IS/app/Services/AdminDataExportService.php), [ActivityLogController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/ActivityLogController.php#L15-L77), [console.php](file:///home/arch13/code/laravel/RF_IS/routes/console.php#L17-L24) |
| **End States**        | Merged multi-role dashboard rendered, Excel workbook downloaded, audit logs viewed or pruned                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         |

### As-Is BPMN Flow: Dashboard Aggregation, Announcements, Exports & Audit

```mermaid
flowchart TD
    subgraph User["Authenticated User"]
        S1(["Start: Open Dashboard / Announcements"]) --> T1["GET /dashboard or GET /announcements"]
    end

    subgraph Admin["Admin"]
        S2(["Start: Publish / Export / Audit"]) --> T2["CRUD /announcements (target_role, publish_at, expire_at)"]
        T3["GET /admin/data-export/download (Excel single/multi-sheet)"]
        T4["GET /admin/activity-logs (filter & paginate)"]
    end

    subgraph System["System / Scheduler"]
        T1 --> T5["DashboardController merges metrics/rows across all assigned roles"]
        T5 --> E1(("End: Scoped dashboard & active announcements"))
        T3 --> T6["AdminDataExportService builds Excel synchronously in HTTP request"]
        T6 --> E2(("End: Streamed .xlsx file"))
        TM1(["Timer: Daily at 02:00"]) --> T7["activity-logs:prune --days=90 deletes old logs"]
        T7 --> E3(("End: Logs pruned without ActivityLog entry"))
    end
```

### As-Is Business Rules

- `DashboardController` resolves all roles from `RoleResolver::rolesFor($user)` and merges cards/rows without leaking admin data to coach/athlete-only users.
- Announcements filter visibility by `target_role` (`ALL`, `ADMIN`, `COACH`, `ATHLETE`), `is_active`, `publish_at`, and `expire_at`.
- `ActivityLog` entries older than 90 days are deleted daily at `02:00` via `activity-logs:prune`.

### What Needs to Be Improved

1. **Passive Role-Only Announcements**: Announcements cannot target a specific Branch or Class/Group, have no unread/acknowledgment tracking, and trigger no push/email/WhatsApp delivery.
2. **Synchronous Heavy File Exports**: Multi-sheet Excel exports (`AdminDataExportController`) and championship athlete photo ZIP exports (`EventAthletePhotoExportController`) execute synchronously inside the HTTP request, risking timeouts as datasets grow.
3. **CLI / Scheduler Audit Blind Spot**: [ActivityLogger.php](file:///home/arch13/code/laravel/RF_IS/app/Support/ActivityLogger.php) expects an HTTP `Request`, so background cron commands (`tuition:generate-monthly`, `sessions:generate-from-weekly`, `activity-logs:prune`) do not write execution records into `activity_logs`.

---

## 13. Consolidated Improvement Matrix (Prioritized Backlog)

> [!IMPORTANT]
> Use this prioritized backlog to plan **To-Be** BPMN improvements before writing code. **P0** items address silent failures, financial/status integrity bugs, and anti-fraud gaps in the current As-Is design.

| Priority | Feature Area             | As-Is Issue                                                                                              | Recommended To-Be Improvement                                                                                  | Code Reference                                                                                                                              |
| -------- | ------------------------ | -------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------- |
| **P0**   | **Monthly Tuition Cron** | Exact-minute check (`H:i === scheduledTime`) skips the whole month if the 60-second window is missed     | Change trigger to `>= scheduledAt` + check `last_generated_period` or rely on idempotent `billing_run_key`     | [GenerateMonthlyTuitionBills.php](file:///home/arch13/code/laravel/RF_IS/app/Console/Commands/GenerateMonthlyTuitionBills.php#L37)          |
| **P0**   | **QR Attendance**        | Branch GPS coordinates & radius are configured but never checked on QR scan; QR never auto-expires       | Enforce Haversine distance vs `attendance_radius_meters` and add configurable `attendance_closes_at` TTL       | [RecordQrAttendance.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Attendance/RecordQrAttendance.php#L18-L103)                     |
| **P0**   | **Championships**        | Settling a `CHAMPIONSHIP` bill does not promote `EventRegistration.status` to `CONFIRMED`                | Promote linked `EventRegistration` to `CONFIRMED` when `remaining_amount <= 0`                                 | [ChampionshipPaymentController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/ChampionshipPaymentController.php)          |
| **P0**   | **Championship Results** | Recording `medal = NONE` inserts a permanent, uneditable `UserAchievement`                               | Only `updateOrCreate` `UserAchievement` for `GOLD`/`SILVER`/`BRONZE`; delete if changed to `NONE`              | [ChampionshipController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/ChampionshipController.php#L394-L408)              |
| **P0**   | **Account Provisioning** | Assigning `athlete` role does not create an `Athlete` row (unlike `Coach`), blocking QR & events         | Auto-provision a minimal `Athlete` profile (or require branch/group in invite modal) on role sync              | [UserRoleManagementService.php](file:///home/arch13/code/laravel/RF_IS/app/Services/UserRoleManagementService.php#L75-L92)                  |
| **P1**   | **Weekly Schedules**     | Duplicate check only catches identical start/end times; no holiday blackout dates                        | Add interval-overlap validation per coach/group/branch and a holiday blackout calendar                         | [WeeklyScheduleController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Training/WeeklyScheduleController.php#L332-L352) |
| **P1**   | **Attendance**           | No auto-`LATE` threshold; no Athlete `EXCUSED` leave workflow; Coach check-in hard-locks at midnight     | Add late threshold minutes, athlete excuse request/approval, and configurable coach check-in grace window      | [AttendanceController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/AttendanceController.php#L342-L346)                  |
| **P1**   | **Coach Payroll**        | Single-step immutable `COMPLETED` receipt; no transfer proof upload or contract rate card on `Coach`     | Add `DRAFT -> APPROVED -> PAID` states with payout proof and stored coach rate settings                        | [AdminPayrollController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/AdminPayrollController.php#L202-L250)        |
| **P1**   | **Payments & Billing**   | Static QRIS only; no combined multi-bill checkout; no automated invoice/rejection notifications          | Integrate dynamic QRIS/VA webhook or multi-bill cart + dispatch email/WhatsApp notifications                   | [ReviewPaymentProof.php](file:///home/arch13/code/laravel/RF_IS/app/Actions/Payments/ReviewPaymentProof.php)                                |
| **P1**   | **Championships**        | Athlete restricted to 1 category per event; `create_payment` defaults `false` on managed adds            | Key uniqueness on `(event_id, athlete_id, category)` and default `create_payment` cleanly from `entry_fee > 0` | [ChampionshipController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/ChampionshipController.php#L459-L468)              |
| **P2**   | **Account Lifecycle**    | `invited` accounts cannot transition to `active`/`suspended` manually                                    | Allow Admin activation/revocation of `invited` accounts with explicit audit logging                            | [AdminAccountController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/AdminAccountController.php#L99-L118)         |
| **P2**   | **Branches & Classes**   | Branch `is_active` silently downgrades to `false`; confusing `Group` vs `TrainingGroup` naming           | Return explicit validation error on incomplete active branch; unify naming and Coach permissions               | [BranchController.php](file:///home/arch13/code/laravel/RF_IS/app/Http/Controllers/Admin/BranchController.php#L149-L161)                    |
| **P2**   | **Profiles & Guardians** | Guardian contacts are passive fields; 4 fragmented profile endpoints; inconsistent `verified` middleware | Add guardian notification channel, unified onboarding wizard, and consistent middleware                        | [settings.php](file:///home/arch13/code/laravel/RF_IS/routes/settings.php#L12-L53)                                                          |
| **P2**   | **Exports, Audit & UX**  | Sync heavy exports; CLI jobs invisible in `activity_logs`; routes scattered across `settings.php`        | Queue large exports, support nullable-request CLI `ActivityLogger`, and consolidate route files                | [ActivityLogger.php](file:///home/arch13/code/laravel/RF_IS/app/Support/ActivityLogger.php)                                                 |
