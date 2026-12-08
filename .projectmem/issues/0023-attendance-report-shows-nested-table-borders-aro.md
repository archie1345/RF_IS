# #0023 Attendance report shows nested table borders around detail section

- 2026-12-08T04:59:01Z `issue`: Attendance report shows nested table borders around detail section [resources/js/pages/AdminAttendanceReportPage.vue]
- 2026-12-08T04:59:36Z `attempt`: Removed outer attendance report card border and padding so DataTable supplies the only outline; Prettier and typecheck passed. [resources/js/pages/AdminAttendanceReportPage.vue] (worked)
- 2026-12-08T04:59:40Z `fix`: Attendance report filter area no longer draws a second border around DataTable; only DataTable retains the outline. [resources/js/pages/AdminAttendanceReportPage.vue]
