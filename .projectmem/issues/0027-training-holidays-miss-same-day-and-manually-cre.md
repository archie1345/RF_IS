# #0027 Training holidays miss same-day and manually created sessions; session create/update can bypass branch holiday blackout

- 2026-12-08T07:56:11Z `issue`: Training holidays miss same-day and manually created sessions; session create/update can bypass branch holiday blackout [app/Http/Controllers/Admin/TrainingHolidayController.php:43]
- 2026-12-08T08:01:12Z `attempt`: Expanded holiday blackout to same-day unstarted sessions and all session types; blocked manual create/update and one-day classes. Pint, PHP lint, unit test pass; feature test blocked by missing pdo_sqlite. [app/Http/Controllers/Admin/TrainingHolidayController.php:43] (partial)
