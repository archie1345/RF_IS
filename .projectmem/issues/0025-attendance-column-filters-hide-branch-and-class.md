# #0025 Attendance column filters hide branch and class, disappear on mobile, and can be clipped by the table scroll container.

- 2026-12-08T05:36:25Z `issue`: Attendance column filters hide branch and class, disappear on mobile, and can be clipped by the table scroll container. [resources/js/components/shared/DataTable.vue]
- 2026-12-08T05:38:18Z `attempt`: Replaced inline header panels with portal popovers, added mobile access, restored branch and class under Atlet, and added attendance percentage range. Typecheck and diff checks pass. [resources/js/components/shared/DataTable.vue] (worked)
- 2026-12-08T05:38:22Z `fix`: Attendance table renders header filter popovers outside the scrolling container, with mobile filter access and all report filters mapped to visible columns. Vue typecheck and diff checks passed. [resources/js/components/shared/DataTable.vue]
