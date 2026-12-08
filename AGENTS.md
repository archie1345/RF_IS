# Repository Guidelines

## Semantic File Naming & Organization Rules

Follow [file-naming-conventions.md](docs/architecture/file-naming-conventions.md) and [project-structure.md](docs/architecture/project-structure.md) whenever adding or moving files:

1. **Organize by business domain:** Place controllers under `app/Http/Controllers/<Domain>/` (`Admin`, `Attendance`, `Auth`, `Championships`, `Payments`, `Profiles`, `Settings`, `Training`) and Inertia pages under `resources/js/pages/<domain>/` (`admin`, `attendance`, `auth`, `championships`, `payments`, `profiles`, `settings`, `training`). Only top-level pages (`Welcome`, `Dashboard`, `AnnouncementsPage`, `ErrorPage`) belong at `resources/js/pages/` root.
2. **Name files by actual responsibility:** Avoid vague names like `Helper`, `Utils`, `Common`, `Data`, `Feature`, `Manager`, or `Handler`. Use `EntityController`, `EntityIndexPageController`, `VerbEntity` (Actions), `Store/UpdateEntityRequest`, `DomainResponsibilityService`, `EntityPolicy`, `EntityRowPresenter`, `<PageName>.types.ts`, and `use<Capability>.ts`.
3. **Preserve distinct domain terminology:**
   - Use `ClassGroup` / `Group` (`class_groups`) for scheduled classes and `TrainingGroup` (`training_groups`) for athlete cohorts.
   - Use `TrainingSession` (never bare `Session`) for training session controllers, policies, presenters, and pages.
   - Use `Championship*` for championship controllers and pages, and `Payment*` vs `Billing*` for ledger vs billing rules.
4. **Never rename protected contracts:** Do not rename executed migrations (`database/migrations/*`) or active Eloquent models (`app/Models/*`, whose class names are persisted in `activity_logs.subject_type`), and never break route URLs/names without explicit migration.
5. **Keep feature UI cohesive:** Place feature-specific Vue components under `resources/js/features/<domain>/components/` and genuinely cross-domain UI under `resources/js/components/shared/` or `resources/js/components/forms/`.
