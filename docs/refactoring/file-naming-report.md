# RF_IS Semantic File Naming & Organization Refactor Report

**Branch:** `refactor/semantic-file-naming`
**Base Branch:** `UI-redesign`
**Date:** 2026-12-08

## 1. Summary Metrics

| Metric | Count |
| --- | ---: |
| Total project-owned files audited | 637 |
| Files renamed (same directory) | 16 |
| Files moved (new domain directory) | 31 |
| Files renamed and moved | 16 |
| **Total files refactored** | **63** |
| Files flagged for `MANUAL_REVIEW` | 5 |
| Files intentionally retained (`KEEP`) | 569 |

## 2. Old-to-New File Path Mapping

### Backend — Administration (7 files)
- `app/Http/Controllers/AdminController.php` → `app/Http/Controllers/Admin/AdminAccountProfileController.php`
- `app/Http/Controllers/Admin/AdminPageController.php` → `app/Http/Controllers/Admin/AdminAccountsPageController.php`
- `app/Http/Controllers/ActivityLogController.php` → `app/Http/Controllers/Admin/AdminActivityLogController.php`
- `app/Http/Controllers/Admin/Features/AdminPeopleFeatureController.php` → `app/Http/Controllers/Admin/Features/AdminMemberDirectoryController.php`
- `app/Http/Controllers/Admin/Features/AdminEventFeatureController.php` → `app/Http/Controllers/Admin/Features/AdminEventHistoryController.php`
- `app/Http/Controllers/Admin/Features/AdminScheduleFeatureController.php` → `app/Http/Controllers/Admin/Features/AdminDailyScheduleController.php`
- `app/Http/Controllers/Admin/GroupController.php` → `app/Http/Controllers/Admin/ClassGroupController.php`

### Backend — Profiles, Directory & Achievements (8 files)
- `app/Http/Controllers/UserAchievementController.php` → `app/Http/Controllers/Profiles/SelfAchievementController.php`
- `app/Http/Controllers/Profiles/UserAchievementController.php` → `app/Http/Controllers/Profiles/ProfileAchievementController.php`
- `app/Http/Controllers/Profiles/UserCertificationController.php` → `app/Http/Controllers/Profiles/ProfileCertificationController.php`
- `app/Http/Controllers/ProfileAccessController.php` → `app/Http/Controllers/Profiles/UserProfileController.php`
- `app/Http/Controllers/UserDirectoryController.php` → `app/Http/Controllers/Profiles/UserDirectoryController.php`
- `app/Http/Controllers/UserFileController.php` → `app/Http/Controllers/Profiles/UserFileDownloadController.php`
- `app/Support/Profile/ProfilePageData.php` → `app/Support/Profile/ProfileViewDataBuilder.php`
- `app/Support/Profile/ProfileMedia.php` → `app/Support/Profile/ProfileMediaStorage.php`

### Backend — Championships & Payments (10 files)
- `app/Http/Controllers/ChampionshipController.php` → `app/Http/Controllers/Championships/ChampionshipController.php`
- `app/Http/Controllers/ChampionshipPageController.php` → `app/Http/Controllers/Championships/ChampionshipIndexPageController.php`
- `app/Http/Controllers/ChampionshipExportController.php` → `app/Http/Controllers/Championships/ChampionshipRosterExportController.php`
- `app/Http/Controllers/ChampionshipPaymentController.php` → `app/Http/Controllers/Championships/ChampionshipPaymentSettlementController.php`
- `app/Http/Controllers/EventAthletePhotoExportController.php` → `app/Http/Controllers/Championships/ChampionshipPhotoArchiveExportController.php`
- `app/Http/Controllers/PaymentController.php` → `app/Http/Controllers/Payments/PaymentController.php`
- `app/Http/Controllers/PaymentPageController.php` → `app/Http/Controllers/Payments/PaymentIndexPageController.php`
- `app/Http/Controllers/PaymentExportController.php` → `app/Http/Controllers/Payments/PaymentCsvExportController.php`
- `app/Http/Controllers/PaymentProofFileController.php` → `app/Http/Controllers/Payments/PaymentProofFileController.php`
- `app/Http/Controllers/QrisPaymentPageController.php` → `app/Http/Controllers/Payments/QrisPaymentPageController.php`

### Backend — Training, Attendance, Exports & Concerns (11 files)
- `app/Http/Controllers/SessionController.php` → `app/Http/Controllers/Training/TrainingSessionController.php`
- `app/Http/Controllers/AttendanceController.php` → `app/Http/Controllers/Attendance/AttendanceController.php`
- `app/Http/Controllers/AttendanceScanController.php` → `app/Http/Controllers/Attendance/QrAttendanceScanController.php`
- `app/Http/Controllers/SessionAttendanceQrController.php` → `app/Http/Controllers/Attendance/SessionAttendanceQrController.php`
- `app/Policies/SessionPolicy.php` → `app/Policies/TrainingSessionPolicy.php`
- `app/Presenters/SessionRowPresenter.php` → `app/Presenters/TrainingSessionRowPresenter.php`
- `app/Exports/CombinedDataExport.php` → `app/Exports/CombinedSpreadsheetExport.php`
- `app/Exports/SelectedDataExport.php` → `app/Exports/QueryDatasetSheetExport.php`
- `app/Exports/MultiSheetExport.php` → `app/Exports/MultiSheetWorkbookExport.php`
- `app/Http/Controllers/Concerns/FormatsPresentationData.php` → `app/Http/Controllers/Concerns/FormatsDisplayValues.php`
- `app/Presenters/Concerns/FormatsPresenterData.php` → `app/Presenters/Concerns/FormatsPresenterValues.php`

### Frontend — Inertia Pages & Feature Components (27 files)
- `resources/js/pages/AdminPage.vue` → `resources/js/pages/admin/AdminAccountsPage.vue`
- `resources/js/pages/AdminActivityLogsPage.vue` → `resources/js/pages/admin/AdminActivityLogsPage.vue`
- `resources/js/pages/AdminAttendanceReportPage.vue` → `resources/js/pages/admin/AdminAttendanceReportPage.vue`
- `resources/js/pages/AdminClassesPage.vue` → `resources/js/pages/admin/AdminClassesPage.vue`
- `resources/js/pages/AdminFeaturePage.vue` → `resources/js/pages/admin/AdminFeaturePage.vue`
- `resources/js/pages/AdminGroupsPage.vue` → `resources/js/pages/admin/AdminGroupsPage.vue`
- `resources/js/pages/AdminGroupsPage.types.ts` → `resources/js/pages/admin/AdminGroupsPage.types.ts`
- `resources/js/pages/AdminLocationsPage.vue` → `resources/js/pages/admin/AdminLocationsPage.vue`
- `resources/js/pages/AttendancePage.vue` → `resources/js/pages/attendance/AttendancePage.vue`
- `resources/js/pages/AttendancePage.types.ts` → `resources/js/pages/attendance/AttendancePage.types.ts`
- `resources/js/pages/AttendanceScanPage.vue` → `resources/js/pages/attendance/AttendanceScanPage.vue`
- `resources/js/pages/AttendanceScanPage.types.ts` → `resources/js/pages/attendance/AttendanceScanPage.types.ts`
- `resources/js/pages/SessionAttendancePage.vue` → `resources/js/pages/attendance/SessionAttendancePage.vue`
- `resources/js/pages/SessionAttendancePage.types.ts` → `resources/js/pages/attendance/SessionAttendancePage.types.ts`
- `resources/js/pages/SessionsPage.vue` → `resources/js/pages/training/TrainingSessionsPage.vue`
- `resources/js/pages/SessionsPage.types.ts` → `resources/js/pages/training/TrainingSessionsPage.types.ts`
- `resources/js/pages/WeeklySchedulePage.vue` → `resources/js/pages/training/WeeklySchedulePage.vue`
- `resources/js/pages/ChampionshipsPage.vue` → `resources/js/pages/championships/ChampionshipsPage.vue`
- `resources/js/pages/ChampionshipDetailPage.vue` → `resources/js/pages/championships/ChampionshipDetailPage.vue`
- `resources/js/pages/EventHistoryPage.vue` → `resources/js/pages/championships/EventHistoryPage.vue`
- `resources/js/pages/PaymentsPage.vue` → `resources/js/pages/payments/PaymentsPage.vue`
- `resources/js/pages/PaymentsPage.types.ts` → `resources/js/pages/payments/PaymentsPage.types.ts`
- `resources/js/pages/QrisPaymentPage.vue` → `resources/js/pages/payments/QrisPaymentPage.vue`
- `resources/js/pages/CoachPayrollPage.vue` → `resources/js/pages/payments/CoachPayrollPage.vue`
- `resources/js/pages/AthletesPage.vue` → `resources/js/pages/profiles/AthletesPage.vue`
- `resources/js/pages/AchievementsPage.vue` → `resources/js/pages/profiles/AchievementsPage.vue`
- `resources/js/components/attendance/AthleteQrScanner.vue` → `resources/js/features/attendance/components/AthleteQrScanner.vue`

## 3. Validation Results

| Check | Result | Notes |
| --- | --- | --- |
| `composer dump-autoload -o --strict-psr` | **PASS** | 9,783 classes, zero PSR-4 violations |
| Normalized route comparison (`route:list --json`) | **PASS** | 194 before vs 194 after — 100% identical method/URI/name/middleware |
| `php artisan route:cache` & `config:cache` | **PASS** | Cached and cleared cleanly |
| Inertia page resolution check | **PASS** | 42/42 `Inertia::render()` targets resolve to existing `.vue` files |
| `vendor/bin/pint --parallel --test` | **PASS** | 401 PHP files passed |
| Pest full test suite (Docker isolated SQLite) | **PASS (0 regressions)** | 280 passed, 7 pre-existing failures (2,366 assertions) — identical to baseline |
| `npm run lint:check` (ESLint) | **PASS** | 0 errors, 0 warnings |
| `npm run typecheck` (`vue-tsc`) | **PASS** | 0 errors |
| `npm run typecheck:e2e` (`tsc`) | **PASS** | 0 errors |
| `npm run build` (Vite + Wayfinder) | **PASS** | 3,718 modules transformed, built in 11.68s |

### Pre-Existing Failures (Unchanged from Baseline)
1. `Tests\Feature\AccountLifecycleTest > it enforces supported admin status transitions`
2. `Tests\Feature\AdminAccountActiveStateTest > invited accounts require a password when manually activated by an admin`
3–7. Five tests in `Tests\Feature\Phase1P0ImprovementsTest` (pre-existing WIP modifications on `UI-redesign`).

## 4. Compatibility & Remaining Manual Review Items

- **Active Eloquent Models preserved:** `ActivityLogger` stores `$subject->getMorphClass()` in `activity_logs.subject_type`, so all active models under `app/Models/` retained their class names to guarantee backward compatibility.
- **Presentation traits preserved separately:** `FormatsDisplayValues` (`Rp1.000`) and `FormatsPresenterValues` (`Rp 1.000`) were renamed for clarity without altering their spacing output.
- **Manual Review candidates:**
  1. `app/Models/Session.php` (unused legacy model for pre-rename `coach_sessions` table)
  2. `app/Http/Controllers/Admin/Features/AdminFinanceFeatureController.php` (unused legacy controller superseded by `BillingSettingsController`)
  3. `resources/js/components/forms/FileUploadField.vue` (thin inner primitive used only by `FormFileField.vue`)
  4. `resources/js/pages/profiles/ProfileRosterPage.vue` (unused wrapper around `AthletesPage.vue`)
  5. `resources/js/types/childProfile.ts` (unused legacy type from removed parent role)

## 5. Git Commits & Rollback Instructions

Commits on `refactor/semantic-file-naming`:
1. `262eca2c` — `docs: add semantic file naming refactor plan`
2. `999458d1` — `refactor(admin): rename and organize admin controllers by responsibility`
3. `891663e7` — `refactor(profiles): unify profile controllers and clarify support classes`
4. `242db28d` — `refactor(championships,payments): group controllers into domain namespaces`
5. `b63ac19b` — `refactor(training,attendance,exports): organize controllers, exports, and presentation traits`
6. `bc58bd28` — `refactor(frontend): organize Inertia pages and attendance scanner by domain`
7. Documentation commit adding `project-structure.md`, `file-naming-conventions.md`, `file-naming-report.md`, and `AGENTS.md` updates.

### Rollback
To roll back the entire refactor without affecting `UI-redesign` or `main`:
```bash
git checkout UI-redesign
git branch -D refactor/semantic-file-naming
```
Or to revert an individual domain batch on `refactor/semantic-file-naming`:
```bash
git revert <commit-hash>
composer dump-autoload -o
npm run build
```
