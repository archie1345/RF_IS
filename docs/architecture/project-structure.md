# RF_IS Project Structure & Feature Navigation Guide

This document is the primary navigation guide for locating backend, frontend, routing, and test files by business domain in the RF_IS repository.

## 1. Top-Level Directory Layout

```text
app/
├── Actions/                 # Single-purpose domain write actions (Attendance, Fortify, Payments, Profiles, Sessions, Users)
├── Concerns/                # Shared validation rule traits
├── Console/Commands/        # Artisan commands (finance audit, monthly tuition, weekly sessions, proof privatization)
├── Exports/                 # Maatwebsite Excel workbook & sheet exporters
├── Http/
│   ├── Controllers/
│   │   ├── Admin/           # Admin accounts, activity logs, billing, branches, class groups, data export, payroll, holidays, templates
│   │   │   └── Features/    # Admin summary/report controllers (attendance report, daily schedule, event history, member directory)
│   │   ├── Attendance/      # Attendance index/mutations, QR scan, session QR lifecycle
│   │   ├── Auth/            # User invitation acceptance
│   │   ├── Championships/   # Championship index, detail/CRUD, roster CSV export, photo archive ZIP export, payment settlement
│   │   ├── Concerns/        # Controller display-value formatting traits
│   │   ├── Payments/        # Payments index, CRUD/proofs/invoices, CSV export, private proof downloads, QRIS page
│   │   ├── Profiles/        # User profiles, athlete/coach directory, self & profile achievements, certifications, private file downloads
│   │   ├── Settings/        # Authenticated user settings workspace (overview, profile, password, 2FA)
│   │   └── Training/        # Training sessions, classes, locations, weekly schedules
│   ├── Middleware/          # Role, active account, locale, appearance, Inertia, input normalization
│   └── Requests/            # FormRequest classes grouped by domain (Attendance, Auth, Payments, Profiles, Sessions, Settings)
├── Mail/                    # Mailable classes
├── Models/                  # Eloquent models (preserved in App\Models\* for morph/table compatibility)
├── Policies/                # Authorization policies (AttendancePolicy, PaymentPolicy, TrainingSessionPolicy)
├── Presenters/              # Table row presenters & presenter formatting concerns
├── Providers/               # AppServiceProvider, FortifyServiceProvider
├── Services/                # Domain services (visibility, eligibility, geofence, QR tokens, billing rules, exports, role safety)
└── Support/                 # Domain value enums/constants, ActivityLogger, CsvCell, RoleResolver, Profile support

resources/js/
├── components/
│   ├── admin/               # Admin administration panels
│   ├── announcements/       # Announcement cards
│   ├── dashboard/           # Dashboard hero, announcement, overview widgets
│   ├── forms/               # Reusable form input, select, stepper, file fields
│   ├── shared/              # Cross-domain UI (DataTable, FormModal, PageSection, StatCard, StatusBadge, LeafletLocationMap, toasts/popups)
│   └── ui/                  # shadcn/reka-ui base primitives
├── composables/             # Vue composables (useRole, useI18n, useAppToast, useAppPopup, etc.)
├── data/                    # Static dashboard & route metadata
├── features/                # Feature-scoped UI components (attendance/, payments/, training/)
├── layouts/                 # App, Auth, and Settings layouts
├── lib/                     # Pure TS utilities (navigation, routeIds, httpStatuses, whatsapp, utils)
├── pages/
│   ├── admin/               # All admin Inertia pages (Accounts, ActivityLogs, AttendanceReport, BillingSettings, Classes, DataExport, Feature, Groups, Locations, Payroll, WhatsAppTemplate)
│   ├── attendance/          # AttendancePage, AttendanceScanPage, SessionAttendancePage
│   ├── auth/                # Login, ForgotPassword, ResetPassword, VerifyEmail, TwoFactorChallenge, ConfirmPassword, AcceptInvitation
│   ├── championships/       # ChampionshipsPage, ChampionshipDetailPage, EventHistoryPage
│   ├── payments/            # PaymentsPage, QrisPaymentPage, CoachPayrollPage
│   ├── profiles/            # AthletesPage, AchievementsPage, ProfileDetailsPage + profile subcomponents/composables/tables
│   ├── settings/            # Overview, ProfileWorkspace, Password, Appearance, TwoFactor
│   ├── training/            # TrainingSessionsPage, WeeklySchedulePage
│   └── *.vue                # Top-level pages (Welcome, Dashboard, AnnouncementsPage, ErrorPage)
└── types/                   # Shared TypeScript domain & UI types

routes/
├── web.php                  # Primary authenticated & public Inertia routes
├── settings.php             # Settings workspace, admin payroll, championship participant routes
├── auth.php                 # Guest invitation acceptance routes
├── api.php                  # Sanctum API, class athlete JSON endpoint, cron trigger
├── admin-data-export.php    # Admin data export & account status routes
├── admin-message-templates.php # Admin WhatsApp template routes
├── legacy-billing.php       # Thin legacy monthly-dues action aliases
└── console.php              # Artisan closures & scheduled tasks
```

## 2. Feature-to-File Index

| Business Domain | Backend Controllers | Actions / Services / Policies | Frontend Pages & Components | Routes | Primary Tests |
| --- | --- | --- | --- | --- | --- |
| **Admin Accounts & Logs** | `Admin/AdminAccountsPageController`, `Admin/AdminAccountController`, `Admin/AdminAccountLifecycleController`, `Admin/AdminAccountProfileController`, `Admin/AdminActivityLogController` | `Actions/Users/*`, `Services/AdminAccountSafetyService`, `Services/UserRoleManagementService`, `Support/ActivityLogger` | `pages/admin/AdminAccountsPage.vue`, `pages/admin/AdminActivityLogsPage.vue`, `components/admin/AdminUserAccountPanel.vue` | `routes/web.php`, `routes/admin-data-export.php` | `AccountLifecycleTest`, `AdminAccountActiveStateTest`, `AdminAccountSecurityTest`, `AdminMultiRoleAccountTest` |
| **Admin Directories & Reports** | `Admin/Features/AdminMemberDirectoryController`, `Admin/Features/AdminAttendanceReportController`, `Admin/Features/AdminDailyScheduleController`, `Admin/Features/AdminEventHistoryController` | `Admin/Features/BaseAdminFeatureController` | `pages/admin/AdminFeaturePage.vue`, `pages/admin/AdminAttendanceReportPage.vue`, `pages/championships/EventHistoryPage.vue` | `routes/web.php` | `SettingsWorkspaceTest`, `EventHistoryEditingTest` |
| **Admin Data Export** | `Admin/AdminDataExportController` | `Services/AdminDataExportService`, `Exports/MultiSheetWorkbookExport`, `Exports/QueryDatasetSheetExport`, `Exports/CombinedSpreadsheetExport` | `pages/admin/AdminDataExportPage.vue` | `routes/admin-data-export.php` | `AdminSelectedDataExportTest` |
| **Billing, Payroll & Templates** | `Admin/BillingSettingsController`, `Admin/AdminPayrollController`, `Admin/InvoiceTemplateController`, `Admin/WhatsAppTemplateController` | `Services/BillingInvoiceGenerator`, `Services/BillingRuleResolver`, `Services/PaymentReminderTemplate`, `Services/PublicContactSettings` | `pages/admin/BillingSettingsPage.vue`, `pages/admin/AdminPayrollPage.vue`, `pages/admin/WhatsAppTemplatePage.vue` | `routes/web.php`, `routes/settings.php`, `routes/admin-message-templates.php`, `routes/legacy-billing.php` | `BillingSettingsTest`, `AdminPayrollManagementTest`, `InvoiceTemplateBrandingTest`, `WhatsAppTemplateTest`, `PublicWhatsAppContactTest` |
| **Training & Scheduling** | `Training/TrainingSessionController`, `Training/WeeklySchedulePageController`, `Training/WeeklyScheduleController`, `Training/TrainingClassController`, `Training/TrainingLocationController`, `Admin/ClassGroupController`, `Admin/TrainingGroupController`, `Admin/BranchController`, `Admin/TrainingHolidayController` | `Actions/Sessions/*`, `Services/SessionVisibilityService`, `Services/SessionEligibilityService`, `Policies/TrainingSessionPolicy`, `Presenters/TrainingSessionRowPresenter` | `pages/training/TrainingSessionsPage.vue`, `pages/training/WeeklySchedulePage.vue`, `pages/admin/AdminClassesPage.vue`, `pages/admin/AdminGroupsPage.vue`, `pages/admin/AdminLocationsPage.vue`, `features/training/components/WeeklyScheduleBoard.vue` | `routes/web.php`, `routes/api.php` | `SessionAuthorizationTest`, `SessionHistoryIntegrityTest`, `WeeklyScheduleAccessLifecycleTest`, `WeeklyScheduleClassificationTest`, `ClassMultipleCoachesTest`, `PrivateSessionVisibilityTest` |
| **Attendance & QR Check-in** | `Attendance/AttendanceController`, `Attendance/QrAttendanceScanController`, `Attendance/SessionAttendanceQrController` | `Actions/Attendance/*`, `Services/AttendanceQrTokenService`, `Services/AttendanceVisibilityService`, `Services/GeofenceService`, `Policies/AttendancePolicy`, `Presenters/AttendanceRowPresenter` | `pages/attendance/AttendancePage.vue`, `pages/attendance/AttendanceScanPage.vue`, `pages/attendance/SessionAttendancePage.vue`, `features/attendance/components/SessionAttendanceQrPanel.vue`, `features/attendance/components/AthleteQrScanner.vue` | `routes/web.php` | `QrAttendanceTest`, `QrAttendanceSessionIsolationTest`, `AttendanceQrLifecycleTest`, `SessionAttendanceQrControllerTest`, `InitializeSessionAttendanceTest` |
| **Championships & Events** | `Championships/ChampionshipIndexPageController`, `Championships/ChampionshipController`, `Championships/ChampionshipRosterExportController`, `Championships/ChampionshipPhotoArchiveExportController`, `Championships/ChampionshipPaymentSettlementController` | `Services/EventAccessService`, `Actions/Payments/SyncChampionshipRegistrationStatus` | `pages/championships/ChampionshipsPage.vue`, `pages/championships/ChampionshipDetailPage.vue`, `pages/championships/EventHistoryPage.vue` | `routes/web.php`, `routes/settings.php` | `ChampionshipManagementTest`, `ChampionshipIntegrityTest`, `ChampionshipAthleteRegistrationAccessTest`, `ChampionshipStaffParticipantManagementTest`, `EventAthletePhotoExportTest` |
| **Payments & Finance Ledger** | `Payments/PaymentIndexPageController`, `Payments/PaymentController`, `Payments/PaymentCsvExportController`, `Payments/PaymentProofFileController`, `Payments/QrisPaymentPageController` | `Actions/Payments/*`, `Services/PaymentVisibilityService`, `Policies/PaymentPolicy`, `Presenters/PaymentRowPresenter` | `pages/payments/PaymentsPage.vue`, `pages/payments/QrisPaymentPage.vue`, `pages/payments/CoachPayrollPage.vue`, `features/payments/components/PaymentTransactionHistory.vue`, `features/payments/components/QrisPaymentPanel.vue` | `routes/web.php` | `FinanceLedgerFlowTest`, `PaymentAndAnnouncementFlowTest`, `PaymentProofPrivacyTest`, `QrisPaymentTest`, `MultiRolePaymentContextTest` |
| **Profiles, Directory & Achievements** | `Profiles/UserProfileController`, `Profiles/UserDirectoryController`, `Profiles/CoachProfileController`, `Profiles/SelfAchievementController`, `Profiles/ProfileAchievementController`, `Profiles/ProfileCertificationController`, `Profiles/UserFileDownloadController` | `Actions/Profiles/*`, `Support/Profile/ProfileViewDataBuilder`, `Support/Profile/ProfileMediaStorage`, `Support/Profile/ProfileFormRules` | `pages/profiles/AthletesPage.vue`, `pages/profiles/AchievementsPage.vue`, `pages/profiles/ProfileDetailsPage.vue`, `pages/profiles/components/*` | `routes/web.php` | `SettingsWorkspaceTest`, `UserFilePrivacyTest`, `AthleteMemberNumberTest`, `AthletePrivacyTest` |
| **Settings & Authentication** | `Settings/SettingsOverviewController`, `Settings/ProfileController`, `Settings/PasswordController`, `Settings/TwoFactorAuthenticationController`, `Auth/InvitationController` | `Actions/Fortify/*`, `Providers/FortifyServiceProvider` | `pages/settings/*`, `pages/auth/*` | `routes/settings.php`, `routes/auth.php` | `tests/Feature/Auth/*`, `tests/Feature/Settings/*`, `AccountLifecycleTest` |
| **Dashboard & Announcements** | `DashboardController`, `AnnouncementController` | `Support/RoleResolver` | `pages/Dashboard.vue`, `pages/AnnouncementsPage.vue`, `components/dashboard/*`, `components/announcements/*` | `routes/web.php` | `DashboardTest`, `CombinedMultiRoleDashboardTest`, `AnnouncementDashboardWidgetTest` |
