# RF_IS — Phased Implementation Roadmap (`P0 -> P1 -> P2`)

This roadmap organizes all **21 approved To-Be BPMN proposals** from [TO_BE_BPMN_PROPOSALS.md](file:///home/arch13/code/laravel/RF_IS/docs/TO_BE_BPMN_PROPOSALS.md) into three sequential delivery phases.

> [!NOTE]
> **Approved Policy Defaults:** `TB-SC-01` Option A (multi-slot class schedules), `TB-SC-02` Option A (direct Coach ad-hoc confirmation + Admin coach picker), `TB-SC-04` Option A (hard-block coach/class overlap, warn on same-branch), `TB-AT-01` Option B (soft-flag out-of-range/missing GPS), `TB-FN-02` Option A (multi-bill batch receipt upload), and **Email + In-App** notifications for `TB-SC-07` & `TB-FN-03`.

---

## Phase 1: Critical Reliability, Integrity & Session Creation Core (`P0` — 10 Items)

**Target Scope:** Eliminate silent cron failures, anti-fraud QR gaps, status/data integrity bugs, and the primary Session Creation bottlenecks.

| ID         | Proposal                                                                          | Schema / Architecture Impact                                                                         | Primary Verification                                         |
| ---------- | --------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------- | ------------------------------------------------------------ |
| `TB-ID-01` | Auto-create `Athlete` row on role sync; allow Admin `invited -> active/suspended` | Nullable `athletes.branch_id` & `athletes.group_id`                                                  | Feature + Role lifecycle tests                               |
| `TB-SC-01` | Unified session payload + `1..N` weekly slots per Class (Option A)                | Multi-row `WeeklyTrainingSchedule` per `group_id`                                                    | `GroupController` + `AdminClassesPage.vue` tests             |
| `TB-SC-02` | Admin coach picker (`coach_id`, `coach_ids[]`) & ad-hoc `session_type` (Option A) | `SessionMutationRules`, `CreateSession`, `UpdateSession`, `SessionsPage.vue`                         | Pure-Admin & Coach ad-hoc session tests                      |
| `TB-SC-03` | Override-safe `00:15` generator & Holiday Blackout Calendar                       | `training_holidays` table + `training_sessions.is_manually_overridden` + `TrainingHolidayController` | Holiday unit/feature tests + cron override protection tests  |
| `TB-SC-05` | Just-in-time attendance init & lock session edits only on real check-in history   | `InitializeSessionAttendance::shouldPreInitializeFor`, `UpdateSession::hasRealRowActivity`           | Unit + `SessionHistoryIntegrityTest` + Phase 1 feature tests |
| `TB-AT-01` | Branch GPS geofence soft-flag on QR check-in (Option B)                           | `GeofenceService`, `athlete_attendance` GPS/warning columns, `AttendanceScanPage.vue`                | `GeofenceService` unit tests + QR scan feature tests         |
| `TB-AT-02` | Configurable QR auto-expiry (`attendance_closes_at` TTL) & auto-`LATE` threshold  | `GenerateSessionAttendanceQrRequest`, `SessionAttendanceQrPanel.vue`, `RecordQrAttendance`           | Unit + QR TTL/late feature tests                             |
| `TB-FN-01` | Resilient monthly tuition catch-up cron & CLI `ActivityLog` entry                 | `billing_settings.last_generated_period`, `last_generated_at`, `GenerateMonthlyTuitionBills`         | Unit + `BillingSettingsTest` catch-up tests                  |
| `TB-CH-01` | Auto-promote `EventRegistration.status` to `CONFIRMED` on full settlement         | `SyncChampionshipRegistrationStatus` invoked from proof/manual/status payment actions                | Championship settlement feature test                         |
| `TB-CH-02` | Auto-record `UserAchievement` only for `GOLD` / `SILVER` / `BRONZE`               | `ChampionshipController::recordResult` cleanup on `NONE`                                             | Championship `NONE` medal feature test                       |

---

## Phase 2: Core Workflow Automation, Notifications & Payroll (`P1` — 8 Items)

**Target Scope:** Add operational guardrails, automated Email + In-App alerts, and structured financial/payroll workflows once Phase 1 stabilizes.

| ID         | Proposal                                                                              | Dependencies & Schema Impact                                                                               | Verification Gate                                               |
| ---------- | ------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------- |
| `TB-SC-04` | Interval time-overlap conflict check (Option A: block coach/class, warn branch)       | Builds on `TB-SC-01`/`TB-SC-02`; shared `ScheduleOverlapService`                                           | Unit overlap matrix + schedule/session feature tests            |
| `TB-SC-06` | Split `NEEDS_ASSISTANT` (co-coach join -> `CONFIRMED`) vs Substitute primary transfer | `training_sessions.coverage_mode` / `substitute_requested` + coach notification                            | Coach join & substitute feature tests                           |
| `TB-SC-07` | Athlete dated-session calendar & cancellation/reschedule Email + In-App alerts        | Laravel `Notification` (database + mail) + scoped Athlete `/sessions` view                                 | Notification fake + Athlete visibility tests                    |
| `TB-PR-01` | Coach check-in grace window (`+24h`) & 1-click prompt on sheet/QR open                | Configurable grace hours in `AttendanceController` & `SessionAttendancePage.vue`                           | Coach grace-window feature tests                                |
| `TB-PR-02` | Coach contract rate card + `DRAFT -> APPROVED -> PAID` payroll with payout proof      | `coaches` rate/bank columns, payroll status workflow & proof upload                                        | Payroll lifecycle feature tests                                 |
| `TB-FN-02` | Multi-invoice batch receipt upload & allocation (Option A)                            | `payment_proof_batches` or batch `payment_ids[]` allocation in `SubmitPaymentProof` / `ReviewPaymentProof` | Multi-bill proof upload & approval tests                        |
| `TB-FN-03` | Automated Email + In-App billing alerts (invoice issued, due reminder, proof review)  | Laravel `Notification` classes + scheduled due-reminder Artisan command                                    | `Notification::fake()` assertions across billing & proof review |
| `TB-CH-03` | Multi-category championship entries & default `create_payment = true`                 | Composite uniqueness `(event_id, athlete_id, category)` in `ChampionshipController`                        | Multi-category registration feature tests                       |

---

## Phase 3: Self-Service UX & Platform Hygiene (`P2` — 3 Items)

**Target Scope:** Streamline onboarding UX, athlete excuse handling, and codebase route/naming hygiene.

| ID         | Proposal                                                                               | Dependencies & Scope                                                                             | Verification Gate                                             |
| ---------- | -------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------ | ------------------------------------------------------------- |
| `TB-AT-03` | Athlete self-service `EXCUSED` (`Izin`/`Sakit`) request & Coach approval               | New `attendance_excuse_requests` table + Coach review UI + Email/In-App alert                    | Excuse submission, approval, and QR lock tests                |
| `TB-ID-02` | Unified Athlete Onboarding Wizard (Account + Profile + Branch/Group + Guardian)        | Depends on `TB-ID-01`; single transactional onboarding endpoint & wizard modal                   | End-to-end onboarding feature + Playwright test               |
| `TB-ID-03` | Route consolidation, `TrainingGroup` vs `TrainingClass` cleanup & queued heavy exports | Move payroll/championship/account-status routes to `routes/web.php`; queue Excel/ZIP `app/Jobs/` | Route regression tests, queued export tests & E2E smoke suite |
