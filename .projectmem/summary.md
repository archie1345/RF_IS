# projectmem - RF_IS

_Last updated: 2026-12-08_

## Project purpose
RF IS is a Laravel 12 + Inertia + Vue application for managing athlete and guardian contact records, coach sessions and attendance, manual bill/invoice proof review, championships, and administrative data exports.

## Recent issues
- [OPEN] #0027 Training holidays miss same-day and manually created sessions; session create/update can bypass branch holiday blackout [app/Http/Controllers/Admin/TrainingHolidayController.php:43] (open)
  - Partial attempt: Expanded holiday blackout to same-day unstarted sessions and all session types; blocked manual create/update and one-day classes. Pint, PHP lint, unit test pass; feature test blocked by missing pdo_sqlite. [app/Http/Controllers/Admin/TrainingHolidayController.php:43]
- [OPEN] #0009 Interrupted production audit left identifiable disposable schema/user, app/proxy container names, and proxy Caddyfile; Docker engine is stopped so cleanup and source counts cannot be checked. [/tmp/rfis-production-audit-proxy.8vrmkm/Caddyfile] (open)
  - Partial attempt: Decoded the retained Playwright reports and residual proxy config. The full report is 120 tests with 113 pass, 2 fail, 5 skip; the alleged 43-test interrupted report is not retained. Temp schema/resource identities are derivable, but DB existence and source counts need Docker. [docs/DATABASE_BACKUP_AND_RECOVERY.md:75]
  - Partial attempt: Docker restored; read-only checks confirm 43 source tables, 1 user, 77 migrations batch 3. Exact interrupted run schema/user, two exited containers, and Caddyfile remain. [docs/DATABASE_BACKUP_AND_RECOVERY.md]
  - Partial attempt: Final production audit removed its own temporary schema, user, containers, and proxy directory; source counts remain 43/1/77/batch3. Earlier uniquely named orphan resources remain untouched under the no-destructive-database instruction. [docs/DATABASE_BACKUP_AND_RECOVERY.md]
- [DONE] #0026 DataTable filter controls use modal on desktop and lack shared open state [resources/js/components/shared/DataTableFilterPopover.vue] -> DataTable uses anchored desktop column popovers and a responsive mobile filter dialog with draft/apply, range/date controls, active indicators, Clear All, and URL restore. [resources/js/components/shared/DataTable.vue] (fixed)
  - Partial attempt: Replaced desktop filter dialogs with anchored popovers and shared mobile filter dialog; typecheck passes. [resources/js/components/shared/DataTable.vue]
- [DONE] #0025 Attendance column filters hide branch and class, disappear on mobile, and can be clipped by the table scroll container. [resources/js/components/shared/DataTable.vue] -> Attendance table renders header filter popovers outside the scrolling container, with mobile filter access and all report filters mapped to visible columns. Vue typecheck and diff checks passed. [resources/js/components/shared/DataTable.vue] (fixed)
- [DONE] #0024 DataTable pagination footer renders duplicate old and new row-count selectors [resources/js/components/shared/DataTable.vue] -> Removed duplicate old Jumlah baris selector from pagination footer; new compact selector remains. [resources/js/components/shared/DataTable.vue] (fixed)
- [DONE] #0023 Attendance report shows nested table borders around detail section [resources/js/pages/AdminAttendanceReportPage.vue] -> Attendance report filter area no longer draws a second border around DataTable; only DataTable retains the outline. [resources/js/pages/AdminAttendanceReportPage.vue] (fixed)
- [DONE] #0022 Removed duplicate payment metric cards, switched utility actions to low emphasis, and removed 960px width cap; typecheck and production build passed. [resources/js/pages/PaymentsPage.vue] -> Payments page now uses full available width and omits duplicate metric cards; typecheck, Vite production build, and git diff check pass. [resources/js/pages/PaymentsPage.vue] (fixed)
- [DONE] #0021 Parent-role migration rollback drops guardian contact fields [database/migrations/2026_10_20_000001_remove_parent_role_add_athlete_guardian_fields.php:64] -> Keep guardian columns during rollback because parent schema cannot restore their values; isolated SQLite regression and full backend suite pass. [database/migrations/2026_10_20_000001_remove_parent_role_add_athlete_guardian_fields.php] (fixed)
  - Failed attempt: Isolated SQLite rollback regression failed: migration down() drops guardian_phone and the contact value. No persistent database was touched. [database/migrations/2026_10_20_000001_remove_parent_role_add_athlete_guardian_fields.php:63]
- [DONE] #0020 Legacy public file disks may expose historical uploads by static path [database/migrations/2026_07_24_000002_add_disk_to_user_files_table.php:11] -> Deny direct Apache requests to /storage/user-files while authenticated UserFileController downloads remain available; config regression passes. Production file inventory remains unverified. [public/.htaccess] (fixed)
  - Partial attempt: Confirmed legacy exposure path: public storage symlink serves user-files paths directly; Apache rewrite lacks a deny rule. Added a failing config regression test; production rows remain unverified. [public/.htaccess]
  - Failed attempt: Initial legacy-file test expected HTTP 401, but web middleware correctly redirects unauthenticated browser users to login (302). Update assertion to route contract. [tests/Feature/UserFilePrivacyTest.php:74]
- [DONE] #0019 Combined Excel export bypasses formula-safe cell normalization [app/Services/AdminDataExportService.php:403] -> Normalize formula-like combined-export cell values before workbook serialization; regression and full isolated backend suite pass. [app/Services/AdminDataExportService.php] (fixed)
- [DONE] #0018 Manual coach attendance does not enforce session athlete eligibility [app/Actions/Attendance/CreateAttendanceRecord.php:30] -> Apply session-athlete eligibility to coach manual attendance; allowed, denied, persistence, and full isolated backend tests pass. [app/Actions/Attendance/CreateAttendanceRecord.php] (fixed)
- [DONE] #0017 Coach session creation does not scope submitted group to assignments [app/Actions/Sessions/CreateSession.php:21] -> Reject coach-created sessions for groups outside coach assignments; assigned-group and denial regression tests plus full isolated backend suite pass. [app/Actions/Sessions/CreateSession.php] (fixed)
- ...and 15 older fixed issues not shown (`pjm search`, or `get_issue(issue_id)` via MCP)

## Decisions
- Use a persistent sidebar, neutral surfaces, and subtle red accents as the app-wide UI system.
- Use responsive one, two, or three-column training schedule cards; wrap long fields instead of truncating.
- Keep attendance reports focused on date range, table filters, and row details; remove duplicate summary cards and quick filters.
- Simplify training class list to core fields; place athlete and session actions in their counts, keep edit and delete in row actions.
- Keep training schedule cards at one or two columns and wrap long card content to prevent overflow; leave table layout unchanged.
- Simplify Keuangan & Bayar by using full available content width, reducing duplicate summary metrics, and keeping payment actions role-scoped. [resources/js/pages/PaymentsPage.vue]
- Place DataTable's Jumlah baris selector in the pagination footer beside the visible-row count. [resources/js/components/shared/DataTable.vue]
- Use pill Previous/Next controls, numbered pages with ellipses, and compact item-count selector in shared DataTable pagination. [resources/js/components/shared/DataTable.vue]
- Use compact square pagination with Previous/Next, numbered pages, visible item range, items-per-page selector, and Go to page input. [resources/js/components/shared/DataTable.vue]
- Attendance report uses per-column filter popovers with draft, clear, cancel, and apply actions; other DataTable views keep inline filters. [resources/js/pages/AdminAttendanceReportPage.vue]
- In header-filter tables, hide sort icons while keeping column labels sortable; show filter icons only for columns with filters. [resources/js/components/shared/DataTable.vue]
- Use anchored per-column filter popovers on desktop and one mobile filter dialog; persist applied client filters in table-scoped query parameters. [resources/js/components/shared/DataTable.vue]

## Notes
- Stage (#36)
- Merge branch 'attendance' into stage
- Merge branch 'stage'
- initializing production environment and testing (#52)
- 202608022124 (#54)
- Stage (#56)
- 202607091444
- gotcha: RP-04 legacy instructor summary has no profile-link action in AdminPeopleFeatureController; member rows do link by UUID. Do not infer an instructor-link feature without a requirement.
- New feature: add prefix [.github/workflows/tests.yml]
- Merge: Merge branch 'main' into staging-preparation

## Key files
- `resources/js/pages/AdminFeaturePage.vue`
- `resources/js/pages/AdminAttendanceReportPage.vue`
- `app/Http/Controllers/Admin/Features/AdminAttendanceReportController.php`
- `routes/web.php`
- `app/Actions/Sessions/GenerateWeeklyTrainingSessions.php`
- `app/Http/Controllers/TrainingManagementController.php`
- `resources/js/pages/TrainingManagementPage.vue`
- `app/Http/Controllers/DashboardController.php`
- `.env.example`
- `.env.testing`
- `Dockerfile`
- `README.md`
- `app/Actions/Attendance/BulkUpdateAttendanceStatus.php`
- `app/Actions/Attendance/CreateAttendanceRecord.php`
- `app/Actions/Attendance/GenerateSessionAttendanceQr.php`
- `app/Actions/Attendance/InitializeSessionAttendance.php`
- `app/Actions/Attendance/RecordQrAttendance.php`
- `app/Actions/Attendance/RevokeSessionAttendanceQr.php`
- `app/Actions/Fortify/CreateNewUser.php`
- `app/Actions/Payments/ReviewPaymentProof.php`

## Open questions
- None logged yet.
