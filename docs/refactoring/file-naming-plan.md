# RF_IS Semantic File Naming & Directory Organization Plan

**Branch:** `refactor/semantic-file-naming`
**Date:** 2026-12-08
**Scope:** Structural and semantic file naming/organization refactor (zero functional redesign, zero route URL/name changes, zero database schema/morph-class changes).

## 1. Baseline Summary

- **Project-owned files audited:** 637 (excluding `vendor/`, `node_modules/`, `e2e/node_modules/`, `e2e/artifacts/`, generated Wayfinder `resources/js/actions/`, `resources/js/routes/`, `resources/js/wayfinder/`, and executed database migrations).
- **Routes baseline:** 194 routes captured via `php artisan route:list --json`.
- **Backend test baseline (Docker isolated SQLite):** 280 passed, 7 pre-existing failures (2366 assertions) — 5 in `Phase1P0ImprovementsTest` (pre-existing WIP edits), 1 in `AccountLifecycleTest`, 1 in `AdminAccountActiveStateTest`.
- **Frontend baseline:** `npm run typecheck`, `npm run typecheck:e2e`, `npm run lint:check`, and `npm run build` all pass cleanly.

## 2. Domain Terminology Investigation

| Term Pair / Group | Finding | Decision |
| --- | --- | --- |
| `Group` vs `TrainingGroup` | Distinct business concepts: `Group` (`class_groups` table) is a scheduled training class (has `class_type`, `schedule_mode`, `day_of_week`, `start_time`, `end_time`); `TrainingGroup` (`training_groups` table) is an athlete cohort/category that `hasMany(Group)`. | Keep both Eloquent models untouched (`activity_logs.subject_type` persists morph class names). Rename `Admin\GroupController` → `Admin\ClassGroupController` so controller naming distinguishes class management from `TrainingGroupController`. |
| `Session` vs `TrainingSession` | `TrainingSession` (`training_sessions` table) is the active domain model. `App\Models\Session` points to legacy `coach_sessions` (renamed in `2026_07_02_000001`) and has zero active references. | Keep `TrainingSession`; flag `App\Models\Session` as `MANUAL_REVIEW` (unused legacy model). Rename `SessionController`, `SessionPolicy`, `SessionRowPresenter`, and `SessionsPage.vue` to use `TrainingSession*` terminology. |
| `Event` vs `Championship` | `Event` (`events` table) is the Eloquent model backing championship/UKT events; routes and UI use `championships.*` and `events.*`. | Keep `Event` model untouched (`subject_type` morph persistence). Group all championship controllers under `App\Http\Controllers\Championships\` with consistent `Championship*` names. |
| `User` / `Account` / `Profile` | `User` is the auth/identity model; "Account" refers to admin account lifecycle & status management; "Profile" refers to bio/avatar/athlete/coach/achievement/certification views. | Group profile controllers under `App\Http\Controllers\Profiles\` and admin account controllers under `App\Http\Controllers\Admin\`. |
| `Payment` vs `Billing` | `Payment` is the ledger/invoice/transaction/proof domain; `Billing` (`BillingSettingsController`, `BillingRule`, `BillingSetting`) is automated tuition & one-time charge configuration. | Keep both terms distinct. Group payment controllers under `App\Http\Controllers\Payments\`. |

## 3. Proposed Changes by Domain

### Batch 1 — Administration & Account Management (Backend)

| Current Path | Actual Responsibility | Proposed Path | Action | Risk | Affected Dependencies | Compatibility Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `app/Http/Controllers/AdminController.php` | Shows and updates a user's profile from the admin accounts roster (`admin.accounts.show`, `admin.accounts.profile.update`) | `app/Http/Controllers/Admin/AdminAccountProfileController.php` | `RENAME_AND_MOVE` | Low | `routes/web.php` | Route names/URLs unchanged; Wayfinder regenerates actions |
| `app/Http/Controllers/Admin/AdminPageController.php` | Renders the Admin Accounts overview page (`admin.index`) | `app/Http/Controllers/Admin/AdminAccountsPageController.php` | `RENAME` | Low | `routes/web.php` | Route `admin.index` unchanged |
| `app/Http/Controllers/ActivityLogController.php` | Admin-only activity log viewer (`admin.activity-logs.index`) | `app/Http/Controllers/Admin/AdminActivityLogController.php` | `RENAME_AND_MOVE` | Low | `routes/web.php` | Route `admin.activity-logs.index` unchanged |
| `app/Http/Controllers/Admin/Features/AdminPeopleFeatureController.php` | Renders admin member & instructor directory views (`admin.members`, `admin.instructors`) | `app/Http/Controllers/Admin/Features/AdminMemberDirectoryController.php` | `RENAME` | Low | `routes/web.php` | Removes vague `Feature` suffix |
| `app/Http/Controllers/Admin/Features/AdminEventFeatureController.php` | Renders admin event history (`admin.events.history`) | `app/Http/Controllers/Admin/Features/AdminEventHistoryController.php` | `RENAME` | Low | `routes/web.php` | Removes vague `Feature` suffix |
| `app/Http/Controllers/Admin/Features/AdminScheduleFeatureController.php` | Renders admin daily training schedule (`admin.daily-schedules`) | `app/Http/Controllers/Admin/Features/AdminDailyScheduleController.php` | `RENAME` | Low | `routes/web.php` | Removes vague `Feature` suffix |
| `app/Http/Controllers/Admin/GroupController.php` | Manages `class_groups` CRUD and athlete listing API (`admin.groups.*`, `api.admin.groups.athletes`) | `app/Http/Controllers/Admin/ClassGroupController.php` | `RENAME` | Low | `routes/web.php`, `routes/api.php` | Preserves uncommitted edits in `GroupController.php`; distinguishes from `TrainingGroupController` |

### Batch 2 — Profiles, Directory & Achievements (Backend)

| Current Path | Actual Responsibility | Proposed Path | Action | Risk | Affected Dependencies | Compatibility Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `app/Http/Controllers/UserAchievementController.php` | Self-service `/achievements` page and CRUD for current user | `app/Http/Controllers/Profiles/SelfAchievementController.php` | `RENAME_AND_MOVE` | Low | `routes/web.php` | Resolves duplicate `UserAchievementController` class name |
| `app/Http/Controllers/Profiles/UserAchievementController.php` | Profile-scoped `/users/{user}/achievements` CRUD | `app/Http/Controllers/Profiles/ProfileAchievementController.php` | `RENAME` | Low | `routes/web.php` | Eliminates route import alias collision |
| `app/Http/Controllers/Profiles/UserCertificationController.php` | Profile-scoped `/users/{user}/certifications` CRUD | `app/Http/Controllers/Profiles/ProfileCertificationController.php` | `RENAME` | Low | `routes/web.php` | Consistent with `ProfileAchievementController` |
| `app/Http/Controllers/ProfileAccessController.php` | Profile detail view and account/athlete profile updates (`/users/{user}`) | `app/Http/Controllers/Profiles/UserProfileController.php` | `RENAME_AND_MOVE` | Low | `routes/web.php` | Groups with other `Profiles\` controllers |
| `app/Http/Controllers/UserDirectoryController.php` | Admin athlete/coach directory (`/users`) and athlete record upsert | `app/Http/Controllers/Profiles/UserDirectoryController.php` | `MOVE` | Low | `routes/web.php` | Groups user directory under `Profiles\` |
| `app/Http/Controllers/UserFileController.php` | Authorized private `UserFile` download endpoint (`user-files.download`) | `app/Http/Controllers/Profiles/UserFileDownloadController.php` | `RENAME_AND_MOVE` | Low | `routes/web.php` | Clarifies single-action download responsibility |
| `app/Support/Profile/ProfilePageData.php` | Loads relations and builds Inertia payload & select options for user profiles | `app/Support/Profile/ProfileViewDataBuilder.php` | `RENAME` | Low | `AdminAccountProfileController`, `UserProfileController`, `Settings\ProfileController` | Replaces vague `Data` suffix |
| `app/Support/Profile/ProfileMedia.php` | Stores/deletes profile pictures and private `UserFile` attachments | `app/Support/Profile/ProfileMediaStorage.php` | `RENAME` | Low | `SaveUserAchievement`, `SaveUserCertification`, `UpdateAccountProfile`, `SelfAchievementController`, `ProfileAchievementController`, `ProfileCertificationController`, `Settings\ProfileController` | Clarifies storage responsibility |

### Batch 3 — Championships & Payments (Backend)

| Current Path | Actual Responsibility | Proposed Path | Action | Risk | Affected Dependencies | Compatibility Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `app/Http/Controllers/ChampionshipController.php` | Championship detail view and event/registration/coach/result CRUD | `app/Http/Controllers/Championships/ChampionshipController.php` | `MOVE` | Low | `routes/web.php`, `routes/settings.php` | Groups championship domain controllers |
| `app/Http/Controllers/ChampionshipPageController.php` | Renders championships index page (`championships.index`) | `app/Http/Controllers/Championships/ChampionshipIndexPageController.php` | `RENAME_AND_MOVE` | Low | `routes/web.php` | Preserves uncommitted edits in `ChampionshipPageController.php` |
| `app/Http/Controllers/ChampionshipExportController.php` | Streams championship athlete roster CSV (`championships.export`) | `app/Http/Controllers/Championships/ChampionshipRosterExportController.php` | `RENAME_AND_MOVE` | Low | `routes/web.php` | Clarifies CSV roster export |
| `app/Http/Controllers/ChampionshipPaymentController.php` | Settles championship registration payment (`championships.payments.settle`) | `app/Http/Controllers/Championships/ChampionshipPaymentSettlementController.php` | `RENAME_AND_MOVE` | Low | `routes/web.php` | Clarifies settlement responsibility |
| `app/Http/Controllers/EventAthletePhotoExportController.php` | Exports ZIP archive of championship athlete photos (`championships.photos`) | `app/Http/Controllers/Championships/ChampionshipPhotoArchiveExportController.php` | `RENAME_AND_MOVE` | Low | `routes/web.php` | Aligns `Championship*` terminology |
| `app/Http/Controllers/PaymentController.php` | Payment CRUD, manual transactions, proof review, PDF invoice export | `app/Http/Controllers/Payments/PaymentController.php` | `MOVE` | Low | `routes/web.php` | Groups payment domain controllers |
| `app/Http/Controllers/PaymentPageController.php` | Renders role-aware payments/coach payroll index page (`payments.index`) | `app/Http/Controllers/Payments/PaymentIndexPageController.php` | `RENAME_AND_MOVE` | Low | `routes/web.php` | Clarifies index page responsibility |
| `app/Http/Controllers/PaymentExportController.php` | Streams payments ledger CSV (`payments.export.csv`) | `app/Http/Controllers/Payments/PaymentCsvExportController.php` | `RENAME_AND_MOVE` | Low | `routes/web.php` | Clarifies CSV export |
| `app/Http/Controllers/PaymentProofFileController.php` | Authorized download of payment & transaction proof files | `app/Http/Controllers/Payments/PaymentProofFileController.php` | `MOVE` | Low | `routes/web.php` | Groups under `Payments\` |
| `app/Http/Controllers/QrisPaymentPageController.php` | Renders athlete QRIS payment page (`payments.qris`) | `app/Http/Controllers/Payments/QrisPaymentPageController.php` | `MOVE` | Low | `routes/web.php` | Groups under `Payments\` |

### Batch 4 — Training Sessions, Attendance, Exports & Presentation Concerns (Backend)

| Current Path | Actual Responsibility | Proposed Path | Action | Risk | Affected Dependencies | Compatibility Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `app/Http/Controllers/SessionController.php` | Training session CRUD, attendance sheet, coach attendance, join | `app/Http/Controllers/Training/TrainingSessionController.php` | `RENAME_AND_MOVE` | Low | `routes/web.php` | Aligns with `TrainingSession` model & `Training\` namespace |
| `app/Http/Controllers/AttendanceController.php` | Attendance index, manual create, bulk update, update, coach attend | `app/Http/Controllers/Attendance/AttendanceController.php` | `MOVE` | Low | `routes/web.php` | Groups attendance controllers |
| `app/Http/Controllers/AttendanceScanController.php` | Athlete QR attendance scan show & submit | `app/Http/Controllers/Attendance/QrAttendanceScanController.php` | `RENAME_AND_MOVE` | Low | `routes/web.php` | Clarifies QR scanning responsibility |
| `app/Http/Controllers/SessionAttendanceQrController.php` | Generate & revoke session attendance QR tokens | `app/Http/Controllers/Attendance/SessionAttendanceQrController.php` | `MOVE` | Low | `routes/web.php` | Groups attendance controllers |
| `app/Policies/SessionPolicy.php` | Authorization policy for `TrainingSession` | `app/Policies/TrainingSessionPolicy.php` | `RENAME` | Low | `app/Providers/AppServiceProvider.php` | Matches `TrainingSession` model name |
| `app/Presenters/SessionRowPresenter.php` | Formats `TrainingSession` rows for Inertia tables | `app/Presenters/TrainingSessionRowPresenter.php` | `RENAME` | Low | `TrainingSessionController` | Matches `TrainingSession` terminology |
| `app/Exports/CombinedDataExport.php` | Array-backed combined spreadsheet export sheet | `app/Exports/CombinedSpreadsheetExport.php` | `RENAME` | Low | `app/Services/AdminDataExportService.php` | Removes vague `Data` |
| `app/Exports/SelectedDataExport.php` | Query-backed single-dataset spreadsheet export sheet | `app/Exports/QueryDatasetSheetExport.php` | `RENAME` | Low | `app/Services/AdminDataExportService.php` | Removes vague `Data` |
| `app/Exports/MultiSheetExport.php` | Multi-sheet Excel workbook container | `app/Exports/MultiSheetWorkbookExport.php` | `RENAME` | Low | `AdminDataExportController`, `AdminSelectedDataExportTest` | Clarifies workbook wrapper |
| `app/Http/Controllers/Concerns/FormatsPresentationData.php` | Formats badge payloads and compact Rupiah (`Rp1.000`) for controllers | `app/Http/Controllers/Concerns/FormatsDisplayValues.php` | `RENAME` | Low | 7 controllers | Preserves exact formatting (not merged with presenter trait due to spacing difference) |
| `app/Presenters/Concerns/FormatsPresenterData.php` | Formats badge payloads and spaced Rupiah (`Rp 1.000`) for presenters | `app/Presenters/Concerns/FormatsPresenterValues.php` | `RENAME` | Low | `AttendanceRowPresenter`, `PaymentRowPresenter`, `TrainingSessionRowPresenter` | Removes vague `Data`, preserves exact spacing |

### Batch 5 — Frontend Pages & Feature Components (`resources/js/`)

| Current Path | Actual Responsibility | Proposed Path | Action | Risk | Affected Dependencies | Compatibility Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `resources/js/pages/AdminPage.vue` | Admin accounts overview page | `resources/js/pages/admin/AdminAccountsPage.vue` | `RENAME_AND_MOVE` | Low | `AdminAccountsPageController`, `AdminMultiRoleAccountTest` | Recursive `import.meta.glob('./pages/**/*.vue')` resolves automatically |
| `resources/js/pages/AdminActivityLogsPage.vue` | Admin activity logs page | `resources/js/pages/admin/AdminActivityLogsPage.vue` | `MOVE` | Low | `AdminActivityLogController` | Consolidates all admin pages under `pages/admin/` |
| `resources/js/pages/AdminAttendanceReportPage.vue` | Admin attendance report page | `resources/js/pages/admin/AdminAttendanceReportPage.vue` | `MOVE` | Low | `AdminAttendanceReportController` | Consolidates under `pages/admin/` |
| `resources/js/pages/AdminClassesPage.vue` | Admin classes management page | `resources/js/pages/admin/AdminClassesPage.vue` | `MOVE` | Low | `TrainingClassController`, `ClassMultipleCoachesTest` | Consolidates under `pages/admin/` |
| `resources/js/pages/AdminFeaturePage.vue` | Generic admin directory/daily-schedule table page | `resources/js/pages/admin/AdminFeaturePage.vue` | `MOVE` | Low | `BaseAdminFeatureController`, `SettingsWorkspaceTest` | Consolidates under `pages/admin/` |
| `resources/js/pages/AdminGroupsPage.vue` & `.types.ts` | Admin training groups page & types | `resources/js/pages/admin/AdminGroupsPage.vue` & `.types.ts` | `MOVE` | Low | `TrainingGroupController` | Consolidates under `pages/admin/` |
| `resources/js/pages/AdminLocationsPage.vue` | Admin branch locations page | `resources/js/pages/admin/AdminLocationsPage.vue` | `MOVE` | Low | `TrainingLocationController` | Consolidates under `pages/admin/` |
| `resources/js/pages/AttendancePage.vue` & `.types.ts` | Role-aware attendance overview page & types | `resources/js/pages/attendance/AttendancePage.vue` & `.types.ts` | `MOVE` | Low | `AttendanceController`, `ManualQaRegressionTest`, `QrAttendanceTest` | Groups attendance pages |
| `resources/js/pages/AttendanceScanPage.vue` & `.types.ts` | Athlete QR attendance scan page & types | `resources/js/pages/attendance/AttendanceScanPage.vue` & `.types.ts` | `MOVE` | Low | `QrAttendanceScanController`, `QrAttendanceTest` | Groups attendance pages |
| `resources/js/pages/SessionAttendancePage.vue` & `.types.ts` | Per-session attendance sheet page & types | `resources/js/pages/attendance/SessionAttendancePage.vue` & `.types.ts` | `MOVE` | Low | `TrainingSessionController`, `InitializeSessionAttendanceTest`, `SessionAuthorizationTest` | Groups attendance pages |
| `resources/js/pages/SessionsPage.vue` & `.types.ts` | Training sessions list/management page & types | `resources/js/pages/training/TrainingSessionsPage.vue` & `.types.ts` | `RENAME_AND_MOVE` | Low | `TrainingSessionController`, `SessionAuthorizationTest` | Aligns with `TrainingSession` terminology |
| `resources/js/pages/WeeklySchedulePage.vue` | Weekly training schedule board page | `resources/js/pages/training/WeeklySchedulePage.vue` | `MOVE` | Low | `WeeklySchedulePageController`, `WeeklyScheduleAccessLifecycleTest`, `WeeklyScheduleClassificationTest` | Groups training pages |
| `resources/js/pages/ChampionshipsPage.vue` | Championships listing page | `resources/js/pages/championships/ChampionshipsPage.vue` | `MOVE` | Low | `ChampionshipIndexPageController`, `ChampionshipAthleteRegistrationAccessTest` | Groups championship pages |
| `resources/js/pages/ChampionshipDetailPage.vue` | Championship detail & registration management page | `resources/js/pages/championships/ChampionshipDetailPage.vue` | `MOVE` | Low | `ChampionshipController`, `ChampionshipAthleteRegistrationAccessTest`, `ChampionshipManagementTest`, `SettingsWorkspaceTest` | Groups championship pages |
| `resources/js/pages/EventHistoryPage.vue` | Historical championship events & results page | `resources/js/pages/championships/EventHistoryPage.vue` | `MOVE` | Low | `AdminEventHistoryController`, `EventHistoryEditingTest`, `SettingsWorkspaceTest` | Groups championship pages |
| `resources/js/pages/PaymentsPage.vue` & `.types.ts` | Role-aware payments & finance ledger page & types | `resources/js/pages/payments/PaymentsPage.vue` & `.types.ts` | `MOVE` | Low | `PaymentIndexPageController`, 6 feature tests | Groups payment pages |
| `resources/js/pages/QrisPaymentPage.vue` | Athlete QRIS payment page | `resources/js/pages/payments/QrisPaymentPage.vue` | `MOVE` | Low | `QrisPaymentPageController`, `QrisPaymentTest` | Groups payment pages |
| `resources/js/pages/CoachPayrollPage.vue` | Coach payroll view page | `resources/js/pages/payments/CoachPayrollPage.vue` | `MOVE` | Low | `PaymentIndexPageController`, `AdminPayrollManagementTest`, `MultiRolePaymentContextTest` | Groups payment/payroll pages |
| `resources/js/pages/AthletesPage.vue` | Admin athlete & coach roster directory page | `resources/js/pages/profiles/AthletesPage.vue` | `MOVE` | Low | `UserDirectoryController`, `ProfileRosterPage.vue`, `SettingsWorkspaceTest` | Groups profile/roster pages |
| `resources/js/pages/AchievementsPage.vue` | Self-service user achievements page | `resources/js/pages/profiles/AchievementsPage.vue` | `MOVE` | Low | `SelfAchievementController`, `AttendancePaymentAchievementFixTest` | Groups profile/achievement pages |
| `resources/js/components/attendance/AthleteQrScanner.vue` | Camera QR scanner component for athletes | `resources/js/features/attendance/components/AthleteQrScanner.vue` | `MOVE` | Low | `AttendancePage.vue` | Eliminates split between `components/attendance/` and `features/attendance/` |

## 4. Intentionally Retained (`KEEP`) & `MANUAL_REVIEW` Files

### Intentionally Retained (`KEEP`)
- **All active Eloquent Models (`app/Models/*.php` except `Session.php`):** `ActivityLogger` persists `$subject->getMorphClass()` in `activity_logs.subject_type`. Renaming active models risks breaking historical activity log references, morph resolution, and route bindings.
- **All Actions (`app/Actions/**`), Form Requests (`app/Http/Requests/**`), Services (`app/Services/**`), Middleware (`app/Http/Middleware/**`), Mail (`app/Mail/**`), Console Commands (`app/Console/Commands/**`), Providers (`app/Providers/**`):** Already follow clear VerbEntity, Store/UpdateEntityRequest, DomainResponsibilityService, and EnsureCondition conventions.
- **All Routes (`routes/*.php`), Config (`config/*.php`), Translations (`lang/**`), Blade Views (`resources/views/**`), Executed Migrations (`database/migrations/**`), Seeders (`database/seeders/**`), Factories (`database/factories/**`), Docker/CI/Scripts:** Convention-bound or clearly named.
- **UI Primitives (`resources/js/components/ui/**`), Shared Components (`resources/js/components/shared/**`), Layouts (`resources/js/layouts/**`), Composables (`resources/js/composables/**`), Types (`resources/js/types/**`), Auth/Settings Pages (`resources/js/pages/auth/**`, `resources/js/pages/settings/**`):** Already follow consistent shadcn/reka-ui, Vue composable, and Laravel starter kit conventions.
- **Pest Tests (`tests/**`) and Playwright E2E Tests (`e2e/tests/*.test.ts`):** `e2e/playwright.config.ts` and `package.json` explicitly reference `*.test.ts`; Pest test names are already descriptive and domain-specific.

### Flagged for `MANUAL_REVIEW` (Not Modified in This Refactor)
1. `app/Models/Session.php` — Legacy model pointing to `coach_sessions` (renamed to `training_sessions` in `2026_07_02_000001`). Zero active usages in codebase; candidate for removal after verifying no historical DB audit or rollback script depends on it.
2. `app/Http/Controllers/Admin/Features/AdminFinanceFeatureController.php` — Legacy controller with zero route references (superseded by `BillingSettingsController` and `routes/legacy-billing.php`). Candidate for removal.
3. `resources/js/components/forms/FileUploadField.vue` — Redundant inner primitive wrapped only by `FormFileField.vue`. Candidate to merge into `FormFileField.vue` in a future UI cleanup.
4. `resources/js/pages/profiles/ProfileRosterPage.vue` — Unused 7-line wrapper around `AthletesPage.vue`. Candidate for removal.
5. `resources/js/types/childProfile.ts` — Unused legacy TypeScript type from removed parent role. Candidate for removal.
