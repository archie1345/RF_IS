# #0024 DataTable pagination footer renders duplicate old and new row-count selectors

- 2026-12-08T05:15:01Z `issue`: DataTable pagination footer renders duplicate old and new row-count selectors [resources/js/components/shared/DataTable.vue]
- 2026-12-08T05:15:27Z `attempt`: Removed leftover FormSelectField row-count control so footer shows only compact new selector; Prettier/typecheck/diff check pass. [resources/js/components/shared/DataTable.vue] (worked)
- 2026-12-08T05:15:29Z `fix`: Removed duplicate old Jumlah baris selector from pagination footer; new compact selector remains. [resources/js/components/shared/DataTable.vue]
