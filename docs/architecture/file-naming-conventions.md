# RF_IS File Naming Conventions

These conventions keep backend, frontend, and test files predictable, searchable, and aligned with Laravel and Vue best practices.

## 1. Core Principles

- **Semantic clarity:** A developer must be able to identify a file's responsibility without opening it.
- **Domain grouping:** Place files inside their business domain namespace/folder (`Admin`, `Attendance`, `Championships`, `Payments`, `Profiles`, `Settings`, `Training`) rather than dumping them at a layer root.
- **Avoid vague suffixes/names:** Do not create generic `Helper`, `Utils`, `Common`, `General`, `Manager`, `Handler`, `Data`, `Feature`, `Misc`, or `Main` files unless the name reflects an established framework contract.
- **Preserve distinct domain terms:**
  - `Group` (`class_groups` table) = scheduled training class (`ClassGroupController`).
  - `TrainingGroup` (`training_groups` table) = athlete cohort/category (`TrainingGroupController`).
  - `TrainingSession` (`training_sessions` table) = individual training session instance (never use bare `Session` for training sessions).
  - `Event` / `Championship` = championship or UKT event (`Event` Eloquent model; `Championship*` controllers and pages).
  - `Payment` vs `Billing` = ledger/invoice/proof records (`Payments/`) vs recurring/one-time tuition billing rules (`BillingSettings*`).

## 2. Backend (PHP / Laravel)

| Layer | Directory Pattern | Naming Pattern | Examples |
| --- | --- | --- | --- |
| **Controllers (CRUD / Resource)** | `app/Http/Controllers/<Domain>/` | `<Entity>Controller.php` | `Training/TrainingSessionController.php`, `Payments/PaymentController.php` |
| **Controllers (Page / Invokable)** | `app/Http/Controllers/<Domain>/` | `<Entity><Purpose>PageController.php` or `<Entity><Purpose>Controller.php` | `Payments/PaymentIndexPageController.php`, `Championships/ChampionshipRosterExportController.php` |
| **Actions** | `app/Actions/<Domain>/` | `<Verb><Entity>[Purpose].php` | `Payments/RecordManualPayment.php`, `Attendance/GenerateSessionAttendanceQr.php` |
| **Form Requests** | `app/Http/Requests/<Domain>/` | `<Store\|Update\|Verb><Entity>Request.php` | `Sessions/StoreSessionRequest.php`, `Payments/ReviewPaymentProofRequest.php` |
| **Services** | `app/Services/` | `<Domain><Responsibility>Service.php` (or `<Domain><Noun>.php` for generators/resolvers) | `AttendanceVisibilityService.php`, `BillingRuleResolver.php` |
| **Policies** | `app/Policies/` | `<Model>Policy.php` | `TrainingSessionPolicy.php`, `PaymentPolicy.php` |
| **Presenters** | `app/Presenters/` | `<Entity>RowPresenter.php` | `TrainingSessionRowPresenter.php`, `AttendanceRowPresenter.php` |
| **Exports** | `app/Exports/` | `<Purpose>Export.php` | `MultiSheetWorkbookExport.php`, `QueryDatasetSheetExport.php` |
| **Middleware** | `app/Http/Middleware/` | `Ensure<Condition>.php` or `<Verb><Subject>.php` | `EnsureAccountIsActive.php`, `NormalizeChampionshipRegistrationInput.php` |
| **Models** | `app/Models/` | Singular `PascalCase` | `TrainingSession.php`, `EventRegistration.php` (**Never rename active models without a morph/DB migration plan**) |
| **Support / Concerns** | `app/Support/<Domain>/`, `app/**/Concerns/` | Descriptive noun or verb-phrase trait | `ProfileViewDataBuilder.php`, `ProfileMediaStorage.php`, `FormatsDisplayValues.php` |

## 3. Frontend (Vue / Inertia / TypeScript)

| Layer | Directory Pattern | Naming Pattern | Examples |
| --- | --- | --- | --- |
| **Inertia Pages** | `resources/js/pages/<domain>/` | `<Entity>[Purpose]Page.vue` (auth/settings starter pages keep `Login.vue`, `Overview.vue`, etc.) | `pages/admin/AdminAccountsPage.vue`, `pages/training/TrainingSessionsPage.vue` |
| **Page-local Types** | Co-located with page | `<PageName>.types.ts` | `pages/training/TrainingSessionsPage.types.ts` |
| **Feature Components** | `resources/js/features/<domain>/components/` | `<Domain><Purpose><Role>.vue` | `features/attendance/components/AthleteQrScanner.vue` |
| **Shared Components** | `resources/js/components/shared/` | `<Purpose>.vue` | `DataTable.vue`, `FormModal.vue`, `LeafletLocationMap.vue` |
| **Form Fields** | `resources/js/components/forms/` | `Form<Control>Field.vue` | `FormInputField.vue`, `FormSelectField.vue`, `FormFileField.vue` |
| **Composables** | `resources/js/composables/` | `use<Capability>.ts` | `useRole.ts`, `useI18n.ts`, `useProfilePictureCropper.ts` |
| **Shared Types** | `resources/js/types/` | `<domain>.ts` or `<package>.d.ts` | `domain.ts`, `resource-table.ts`, `profile.ts` |

## 4. Tests

- **Pest Feature & Unit Tests:** `tests/Feature/<DomainPurpose>Test.php` and `tests/Unit/<DomainPurpose>Test.php`.
- **Playwright E2E Tests:** `e2e/tests/<workflow-scope>.test.ts` (matches `e2e/playwright.config.ts` testMatch patterns).

## 5. Protected & Never-Rename Files

- Executed database migrations (`database/migrations/*.php`) — Laravel tracks migration history by filename.
- Active Eloquent model class names (`app/Models/*.php`) — `activity_logs.subject_type` persists morph class names.
- Framework entry points and generated Wayfinder files (`artisan`, `bootstrap/app.php`, `resources/js/actions/`, `resources/js/routes/`, `resources/js/wayfinder/`).
