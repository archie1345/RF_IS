# #0026 DataTable filter controls use modal on desktop and lack shared open state

- 2026-12-08T05:56:20Z `issue`: DataTable filter controls use modal on desktop and lack shared open state [resources/js/components/shared/DataTableFilterPopover.vue]
- 2026-12-08T06:02:02Z `attempt`: Replaced desktop filter dialogs with anchored popovers and shared mobile filter dialog; typecheck passes. [resources/js/components/shared/DataTable.vue] (partial)
- 2026-12-08T06:26:02Z `attempt`: Desktop and mobile Playwright flows pass for popover/modal, draft cancel, apply, and URL back/forward restore. [e2e/tests/data-table-filters.test.ts] (worked)
- 2026-12-08T06:33:13Z `attempt`: Added date/range bounds, query restoration, active indicators, Clear All, and focused desktop/mobile E2E coverage; typecheck, build, and three E2E runs pass. [resources/js/components/shared/DataTable.vue] (worked)
- 2026-12-08T06:33:20Z `fix`: DataTable uses anchored desktop column popovers and a responsive mobile filter dialog with draft/apply, range/date controls, active indicators, Clear All, and URL restore. [resources/js/components/shared/DataTable.vue]
