<script setup lang="ts">
import { ArrowDownUp, ChevronLeft, ChevronRight, Search } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, reactive, ref, useSlots, watch } from 'vue';
import DataTableFilterPopover from '@/components/shared/DataTableFilterPopover.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { useI18n } from '@/composables/useI18n';
import type {
    SelectOption,
    TableBadgeCell,
    TableCell,
    TableColumn,
    TableFilter,
    TableRow,
} from '@/types/resource-table';
import type { DataTableFilterColumns, DataTableFilterValue } from './DataTable.types';

const props = withDefaults(
    defineProps<{
        title: string;
        description?: string;
        columns: TableColumn[];
        rows: TableRow[];
        emptyText?: string;
        actionLabel?: string;
        searchable?: boolean;
        searchPlaceholder?: string;
        paginate?: boolean;
        initialLimit?: number;
        pageSize?: number;
        showRowsPerPage?: boolean;
        rowsPerPageOptions?: number[];
        filters?: TableFilter[];
        filterable?: boolean;
        filterColumns?: DataTableFilterColumns;
        headerFilters?: boolean;
        persistFilters?: boolean;
        rowClickable?: boolean;
        rowClickLabel?: string;
        mobileColumnMode?: 'user' | 'fixed';
    }>(),
    {
        description: '',
        searchable: false,
        paginate: true,
        initialLimit: 10,
        pageSize: 10,
        showRowsPerPage: true,
        rowsPerPageOptions: () => [10, 25, 50],
        filters: () => [],
        filterable: false,
        filterColumns: 'auto',
        headerFilters: true,
        persistFilters: true,
        rowClickable: false,
        rowClickLabel: 'Tekan data untuk membuka detail.',
        mobileColumnMode: 'fixed',
    },
);

const emit = defineEmits<{
    rowClick: [row: TableRow];
}>();

const slots = useSlots();
const { t } = useI18n();
const hasRowActions = Boolean(slots['row-actions']);
const hasHeaderActions = Boolean(slots.actions);
const search = ref('');
const sortKey = ref('');
const sortDirection = ref<'asc' | 'desc'>('asc');
const selectedRowsPerPage = ref(String(props.initialLimit));
const currentPage = ref(1);
const filterValues = reactive<Record<string, DataTableFilterValue>>({});
const openFilterKey = ref<string | null>(null);
const mobileColumnPickerOpen = ref(false);
const mobileVisibleColumnKeys = ref<string[]>(
    props.columns.filter((column) => column.mobileVisible).map((column) => column.key),
);
const expandedMobileRows = ref<string[]>([]);
const expandedDesktopRows = ref<string[]>([]);
const desktopColumns = computed(() => props.columns.filter((column) => column.desktopVisible !== false));
const hiddenDesktopColumns = computed(() => props.columns.filter((column) => column.desktopVisible === false));

function safeId(value: string): string {
    return (
        value
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-|-$/g, '') || 'table'
    );
}

function getCellValue(row: TableRow, key: string): TableCell | undefined {
    return row[key];
}

function isBadgeCell(value: unknown): value is TableBadgeCell {
    return typeof value === 'object' && value !== null && 'kind' in value && value.kind === 'badge';
}

function rowHighlightTone(row: TableRow): 'today' | 'warning' | 'danger' | 'success' | null {
    if (
        row._highlight === 'today' ||
        row._highlight === 'warning' ||
        row._highlight === 'danger' ||
        row._highlight === 'success'
    ) {
        return row._highlight;
    }
    if (row.location_warning === true) {
        return 'warning';
    }
    return null;
}

function desktopRowHighlightClass(row: TableRow): string {
    const tone = rowHighlightTone(row);
    if (tone === 'today') return 'shadow-[inset_2px_0_0_0_var(--color-brand-blue)]';
    if (tone === 'warning') return 'shadow-[inset_2px_0_0_0_var(--color-amber-500)]';
    if (tone === 'danger') return 'shadow-[inset_2px_0_0_0_var(--color-rose-500)]';
    if (tone === 'success') return 'shadow-[inset_2px_0_0_0_var(--color-emerald-500)]';
    return '';
}

function mobileRowHighlightClass(row: TableRow): string {
    const tone = rowHighlightTone(row);
    if (tone === 'today') return 'border-l-2 border-l-brand-blue';
    if (tone === 'warning') return 'border-l-2 border-l-amber-500';
    if (tone === 'danger') return 'border-l-2 border-l-rose-500';
    if (tone === 'success') return 'border-l-2 border-l-emerald-500';
    return '';
}

function statusTone(value: string): TableBadgeCell['tone'] {
    const status = value.trim().toUpperCase();

    if (['PRESENT', 'PAID', 'COMPLETED', 'CONFIRMED', 'APPROVED', 'ACTIVE', 'LUNAS', 'HADIR'].includes(status)) {
        return 'success';
    }
    if (['EXCUSED', 'LATE', 'ONGOING', 'PARTIAL', 'SCHEDULED', 'REGISTERED', 'TERLAMBAT', 'IZIN'].includes(status)) {
        return 'info';
    }
    if (['PENDING', 'WAITING', 'DRAFT', 'NEEDS_ASSISTANT', 'MENUNGGU'].includes(status)) {
        return 'warning';
    }
    if (
        [
            'ABSENT',
            'FAILED',
            'REJECTED',
            'CANCELED',
            'CANCELLED',
            'OVERDUE',
            'INACTIVE',
            'TIDAK HADIR',
            'ALPHA',
        ].includes(status)
    ) {
        return 'danger';
    }

    return 'neutral';
}

function badgeCell(value: TableCell | undefined, columnKey: string): TableBadgeCell | null {
    if (isBadgeCell(value)) return value;

    const statusColumn = ['status', 'proof_status', 'ledger_status', 'next_action'].some(
        (key) => columnKey === key || columnKey.endsWith(`_${key}`),
    );
    if (!statusColumn || value === null || value === undefined || typeof value === 'object') return null;

    return { kind: 'badge', text: String(value), tone: statusTone(String(value)) };
}

function getCellText(value: unknown): string | number | boolean {
    if (isBadgeCell(value)) return String(value.text);
    if (Array.isArray(value)) return value.join(', ');
    if (value === null || value === undefined || value === '') return '-';
    if (typeof value === 'object') return JSON.stringify(value);
    return value as string | number | boolean;
}

function isExternalUrl(value: TableCell | undefined): value is string {
    return typeof value === 'string' && /^https?:\/\//i.test(value);
}

function linkText(value: string): string {
    return value.includes('wa.me') ? 'Buka WhatsApp' : 'Buka';
}

function filterType(filter: TableFilter) {
    return filter.type ?? 'text';
}

function filterMultiple(filter: TableFilter): boolean {
    return filterType(filter) === 'select' && filter.multiple !== false;
}

function filterText(filter: TableFilter, row: TableRow): string {
    const value = filter.accessor ? filter.accessor(row) : getCellValue(row, filter.columnKey ?? filter.key);
    return String(getCellText(value)).trim();
}

const automaticNameFilters = computed<TableFilter[]>(() =>
    props.columns
        .filter(
            (column) =>
                column.filterable === true ||
                (column.filterable !== false &&
                    /name|nama|athlete|atlet|coach|pelatih/i.test(`${column.key} ${column.label}`)),
        )
        .filter((column) => !props.filters.some((filter) => (filter.columnKey ?? filter.key) === column.key))
        .map((column) => ({
            key: `name_${column.key}`,
            columnKey: column.key,
            label: `Search ${column.label}`,
            type: 'text',
            placeholder: `Search ${column.label}`,
        })),
);
const normalizedFilters = computed<TableFilter[]>(() => [...(props.filters ?? []), ...automaticNameFilters.value]);
const hasTableFilters = computed(
    () => normalizedFilters.value.length > 0 && (props.filterable || automaticNameFilters.value.length > 0),
);
const activeFilterSignature = computed(() =>
    normalizedFilters.value
        .map((filter) => `${filter.key}:${JSON.stringify(filterValues[filter.key] ?? '')}`)
        .join('|'),
);
const hasActiveFilters = computed(() => normalizedFilters.value.some((filter) => filterSelections(filter).length > 0));
const clickableHint = computed(() => t(props.rowClickLabel.trim() || 'Tekan data untuk membuka detail.'));
const rowsPerPageSelectId = computed(() => `rows-per-page-${safeId(props.title)}`);
const filterQueryPrefix = computed(() => `dt_${safeId(props.title)}_`);

const rowsPerPageOptions = computed<SelectOption[]>(() => {
    const numericOptions = new Set(
        [...props.rowsPerPageOptions, props.initialLimit, props.pageSize]
            .map(Number)
            .filter((value) => Number.isFinite(value) && value > 0),
    );

    return [
        ...Array.from(numericOptions)
            .sort((left, right) => left - right)
            .map((value) => ({ value: String(value), label: `${value} ${t('baris')}` })),
        { value: 'all', label: 'Semua baris' },
    ];
});

const activePageSize = computed(() => {
    if (selectedRowsPerPage.value === 'all') return Math.max(filteredRows.value.length, 1);
    const parsed = Number(selectedRowsPerPage.value);
    return Number.isFinite(parsed) && parsed > 0 ? parsed : props.pageSize;
});

const popoverFilters = computed(() =>
    hasTableFilters.value
        ? normalizedFilters.value.map((filter) => {
              if (filterType(filter) === 'select') return { ...filter, options: filterOptions(filter) };
              if (filterType(filter) !== 'range') return filter;
              const values = props.rows
                  .map((row) => filterText(filter, row))
                  .filter((value) => value && value !== '-')
                  .map((value) => Number(value.replace(/[^\d.-]/g, '')))
                  .filter(Number.isFinite);
              const min = filter.min ?? (values.length ? Math.min(...values) : 0);
              const max = filter.max ?? (values.length ? Math.max(...values) : 100);
              return { ...filter, min, max: max > min ? max : min + (filter.step ?? 1) };
          })
        : [],
);
const columnFilters = computed(() =>
    Object.fromEntries(
        props.columns.map((column) => [
            column.key,
            popoverFilters.value.filter((filter) => (filter.columnKey ?? filter.key) === column.key),
        ]),
    ),
);
function applyFilters(values: Record<string, DataTableFilterValue>): void {
    Object.assign(filterValues, values);
}

function queryFilterKey(key: string): string {
    return `${filterQueryPrefix.value}${safeId(key)}`;
}

function restoreFiltersFromUrl(): void {
    if (!props.persistFilters) return;
    const params = new URLSearchParams(window.location.search);
    const values: Record<string, DataTableFilterValue> = {};
    normalizedFilters.value.forEach((filter) => {
        const entries = params.getAll(queryFilterKey(filter.key));
        if (filterType(filter) === 'range' || filterType(filter) === 'date') {
            values[filter.key] = entries.length ? entries : [];
        } else if (filterType(filter) === 'select' && filterMultiple(filter)) {
            values[filter.key] = entries;
        } else {
            values[filter.key] = entries[0] ?? '';
        }
    });
    Object.assign(filterValues, values);
}

function syncFiltersToUrl(): void {
    if (!props.persistFilters) return;
    const url = new URL(window.location.href);
    normalizedFilters.value.forEach((filter) => {
        const key = queryFilterKey(filter.key);
        url.searchParams.delete(key);
        const value = filterValues[filter.key];
        const entries = Array.isArray(value) ? value : value ? [value] : [];
        entries.forEach((entry) => url.searchParams.append(key, String(entry)));
    });
    if (url.href !== window.location.href) window.history.pushState(window.history.state, '', url);
}

let skipFilterUrlSync = false;
function handleFilterPopstate(): void {
    skipFilterUrlSync = true;
    restoreFiltersFromUrl();
    queueMicrotask(() => (skipFilterUrlSync = false));
}

function setFilterOpen(key: string, open: boolean): void {
    openFilterKey.value = open ? key : openFilterKey.value === key ? null : openFilterKey.value;
}

function filterSelections(filter: TableFilter): string[] {
    const value = filterValues[filter.key];
    if (Array.isArray(value) && (filterType(filter) === 'range' || filterType(filter) === 'date')) {
        const bounds = value.map(String).map((entry) => entry.trim());
        return bounds.some(Boolean) ? bounds : [];
    }
    if (Array.isArray(value))
        return value
            .map(String)
            .map((entry) => entry.trim())
            .filter(Boolean);
    const singleValue = String(value ?? '').trim();
    return singleValue ? [singleValue] : [];
}

function filterOptions(filter: TableFilter): SelectOption[] {
    if (filter.optionGroups?.length) return filter.optionGroups.flatMap((group) => group.options);
    if (filter.options) return filter.options;

    return Array.from(
        new Set(props.rows.map((row) => filterText(filter, row)).filter((value) => value && value !== '-')),
    )
        .sort((left, right) => left.localeCompare(right))
        .map((value) => ({ value, label: value }));
}

function rowMatchesFilters(row: TableRow): boolean {
    if (!hasTableFilters.value) return true;

    return normalizedFilters.value.every((filter) => {
        const values = filterSelections(filter);
        if (values.length === 0) return true;
        if (filter.match) return values.some((value) => filter.match?.(row, value));

        const candidate = filterText(filter, row).toLowerCase();
        if (filterType(filter) === 'range') {
            const number = Number(candidate.replace(/[^\d.-]/g, ''));
            return (
                candidate !== '-' &&
                Number.isFinite(number) &&
                number >= Number(values[0]) &&
                number <= Number(values[1])
            );
        }
        if (filterType(filter) === 'date') {
            const date = candidate.slice(0, 10);
            return date >= values[0] && (!values[1] || date <= values[1]);
        }
        return filterType(filter) === 'select'
            ? values.some((value) => candidate === value.toLowerCase())
            : candidate.includes(values[0].toLowerCase());
    });
}

function clearFilters(): void {
    normalizedFilters.value.forEach((filter) => {
        filterValues[filter.key] = filterMultiple(filter) ? [] : '';
    });
}

function setSort(column: TableColumn): void {
    if (sortKey.value === column.key) {
        sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc';
        return;
    }
    sortKey.value = column.key;
    sortDirection.value = 'asc';
}

function handleRowClick(row: TableRow): void {
    if (props.rowClickable) emit('rowClick', row);
}

function handleMobileRowClick(row: TableRow): void {
    if (props.mobileColumnMode === 'fixed') {
        expandedMobileRows.value = expandedMobileRows.value.includes(row.id)
            ? expandedMobileRows.value.filter((id) => id !== row.id)
            : [...expandedMobileRows.value, row.id];
    }
    handleRowClick(row);
}

function handleMobileRowKeydown(event: KeyboardEvent, row: TableRow): void {
    if (props.mobileColumnMode !== 'fixed' && !props.rowClickable) return;
    if (!['Enter', ' '].includes(event.key)) return;
    event.preventDefault();
    handleMobileRowClick(row);
}

function handleDesktopRowClick(row: TableRow): void {
    if (hiddenDesktopColumns.value.length) {
        expandedDesktopRows.value = expandedDesktopRows.value.includes(row.id)
            ? expandedDesktopRows.value.filter((id) => id !== row.id)
            : [...expandedDesktopRows.value, row.id];
    }
    handleRowClick(row);
}

function handleDesktopRowKeydown(event: KeyboardEvent, row: TableRow): void {
    if (!hiddenDesktopColumns.value.length && !props.rowClickable) return;
    if (!['Enter', ' '].includes(event.key)) return;
    event.preventDefault();
    handleDesktopRowClick(row);
}

const filteredRows = computed(() => {
    const keyword = search.value.trim().toLowerCase();
    const baseRows = props.rows.filter((row) => {
        const matchesSearch =
            !props.searchable ||
            keyword === '' ||
            props.columns.some((column) =>
                String(getCellText(getCellValue(row, column.key)))
                    .toLowerCase()
                    .includes(keyword),
            );
        return matchesSearch && rowMatchesFilters(row);
    });

    if (!sortKey.value) return baseRows;
    return [...baseRows].sort((a, b) => {
        const left = String(getCellText(getCellValue(a, sortKey.value))).toLowerCase();
        const right = String(getCellText(getCellValue(b, sortKey.value))).toLowerCase();
        const numeric = columnFilters.value[sortKey.value]?.some((filter) => filter.type === 'range');
        const result = left.localeCompare(right, undefined, { numeric });
        return sortDirection.value === 'asc' ? result : -result;
    });
});

const totalPages = computed(() => {
    if (!props.paginate || selectedRowsPerPage.value === 'all') return 1;
    return Math.max(Math.ceil(filteredRows.value.length / activePageSize.value), 1);
});
const paginationItems = computed<Array<number | 'ellipsis'>>(() => {
    if (totalPages.value <= 5) return Array.from({ length: totalPages.value }, (_, index) => index + 1);

    const start = Math.max(2, currentPage.value - 1);
    const end = Math.min(totalPages.value - 1, currentPage.value <= 2 ? 3 : currentPage.value + 1);
    const items: Array<number | 'ellipsis'> = [1];

    if (start > 2) items.push('ellipsis');
    for (let page = start; page <= end; page += 1) items.push(page);
    if (end < totalPages.value - 1) items.push('ellipsis');
    items.push(totalPages.value);

    return items;
});
const visibleRows = computed(() => {
    if (!props.paginate || selectedRowsPerPage.value === 'all') return filteredRows.value;
    const start = (currentPage.value - 1) * activePageSize.value;
    return filteredRows.value.slice(start, start + activePageSize.value);
});
const displayStart = computed(() =>
    visibleRows.value.length === 0 ? 0 : (currentPage.value - 1) * activePageSize.value + 1,
);
const displayEnd = computed(() =>
    visibleRows.value.length === 0 ? 0 : displayStart.value + visibleRows.value.length - 1,
);

watch(
    normalizedFilters,
    (filters) => {
        filters.forEach((filter) => {
            if (filterValues[filter.key] === undefined) filterValues[filter.key] = filterMultiple(filter) ? [] : '';
        });
        Object.keys(filterValues).forEach((key) => {
            if (!filters.some((filter) => filter.key === key)) delete filterValues[key];
        });
    },
    { immediate: true },
);
watch([search, sortKey, sortDirection, () => props.rows.length, selectedRowsPerPage, activeFilterSignature], () => {
    currentPage.value = 1;
});
watch(activeFilterSignature, () => {
    if (!skipFilterUrlSync) syncFiltersToUrl();
});
onMounted(() => {
    restoreFiltersFromUrl();
    window.addEventListener('popstate', handleFilterPopstate);
});
onBeforeUnmount(() => window.removeEventListener('popstate', handleFilterPopstate));
watch(totalPages, (pages) => {
    if (currentPage.value > pages) currentPage.value = pages;
});
</script>

<template>
    <Card class="w-full max-w-full gap-0 overflow-hidden rounded-xl border bg-card py-0 shadow-none">
        <CardHeader class="space-y-3 px-4 pt-4 pb-3 sm:px-5">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <CardTitle class="text-base font-semibold break-words">{{ t(title) }}</CardTitle>
                        <slot v-if="hasHeaderActions" name="actions" />
                    </div>
                    <CardDescription v-if="description" class="text-sm leading-5">{{ t(description) }}</CardDescription>
                    <p v-if="props.rowClickable" class="text-xs text-muted-foreground">{{ clickableHint }}</p>
                </div>

                <div class="flex w-full flex-col gap-2 sm:flex-row sm:items-end lg:w-auto">
                    <div v-if="props.searchable" class="relative w-full sm:w-72">
                        <Search class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <input
                            v-model="search"
                            type="search"
                            class="h-10 w-full rounded-lg border border-input bg-background pr-3 pl-10 text-sm focus:ring-2 focus:ring-ring/25 focus:outline-none"
                            :placeholder="t(props.searchPlaceholder ?? 'Cari data...')"
                        />
                    </div>
                    <Dialog v-if="props.mobileColumnMode === 'user'" v-model:open="mobileColumnPickerOpen">
                        <DialogTrigger as-child>
                            <Button type="button" variant="outline" size="sm" class="min-h-10 w-fit sm:hidden">
                                {{ t('Choose fields') }}
                            </Button>
                        </DialogTrigger>
                        <DialogContent class="max-h-[85dvh] w-[calc(100%-2rem)] overflow-y-auto sm:hidden">
                            <DialogHeader>
                                <DialogTitle>{{ t('Choose fields') }}</DialogTitle>
                                <DialogDescription>{{ t('Select details to show in mobile rows.') }}</DialogDescription>
                            </DialogHeader>
                            <div class="grid gap-3">
                                <label
                                    v-for="column in props.columns"
                                    :key="`mobile-column-picker-${column.key}`"
                                    class="flex min-h-11 items-center gap-3 text-sm"
                                >
                                    <Checkbox
                                        :model-value="mobileVisibleColumnKeys.includes(column.key)"
                                        :aria-label="t(column.label)"
                                        @update:model-value="
                                            (checked) => {
                                                mobileVisibleColumnKeys = checked
                                                    ? [...mobileVisibleColumnKeys, column.key]
                                                    : mobileVisibleColumnKeys.filter((key) => key !== column.key);
                                            }
                                        "
                                    />
                                    {{ t(column.label) }}
                                </label>
                            </div>
                        </DialogContent>
                    </Dialog>
                </div>
            </div>

            <Button
                v-if="hasActiveFilters"
                type="button"
                variant="ghost"
                size="sm"
                class="w-fit text-primary"
                @click="clearFilters"
            >
                {{ t('Clear all filters') }}
            </Button>
        </CardHeader>

        <CardContent class="px-4 pb-4 sm:px-5">
            <div v-if="visibleRows.length > 0" class="grid gap-3 sm:hidden">
                <article
                    v-for="row in visibleRows"
                    :key="row.id"
                    class="min-w-0 rounded-lg border bg-background p-3"
                    :class="[
                        props.rowClickable || props.mobileColumnMode === 'fixed'
                            ? 'cursor-pointer active:bg-muted/40'
                            : '',
                        mobileRowHighlightClass(row),
                    ]"
                    :role="props.rowClickable || props.mobileColumnMode === 'fixed' ? 'button' : undefined"
                    :tabindex="props.rowClickable || props.mobileColumnMode === 'fixed' ? 0 : undefined"
                    :aria-expanded="
                        props.mobileColumnMode === 'fixed' ? expandedMobileRows.includes(row.id) : undefined
                    "
                    @click="handleMobileRowClick(row)"
                    @keydown="handleMobileRowKeydown($event, row)"
                >
                    <dl class="grid gap-2.5">
                        <div
                            v-for="column in props.columns.filter((item) =>
                                props.mobileColumnMode === 'fixed'
                                    ? item.mobileVisible || expandedMobileRows.includes(row.id)
                                    : mobileVisibleColumnKeys.includes(item.key),
                            )"
                            :key="`${row.id}-${column.key}-mobile`"
                            class="grid grid-cols-[minmax(0,0.42fr)_minmax(0,0.58fr)] border-b pb-2.5 last:border-0 last:pb-0"
                        >
                            <dt class="flex items-center justify-between gap-2 text-xs text-muted-foreground">
                                {{ t(column.label) }}
                                <span v-if="columnFilters[column.key]?.length" @click.stop>
                                    <DataTableFilterPopover
                                        :label="t('Filter by :column', { column: t(column.label) })"
                                        :filters="columnFilters[column.key]"
                                        :values="filterValues"
                                        :open="openFilterKey === column.key"
                                        mobile
                                        @apply="applyFilters"
                                        @update-open="setFilterOpen(column.key, $event)"
                                    />
                                </span>
                            </dt>
                            <dd class="min-w-0 text-right text-sm break-words">
                                <slot name="cell" :row="row" :column="column" :value="getCellValue(row, column.key)">
                                    <StatusBadge
                                        v-if="badgeCell(getCellValue(row, column.key), column.key)"
                                        :label="badgeCell(getCellValue(row, column.key), column.key)?.text ?? ''"
                                        :tone="badgeCell(getCellValue(row, column.key), column.key)?.tone"
                                    />
                                    <a
                                        v-else-if="isExternalUrl(getCellValue(row, column.key))"
                                        :href="String(getCellValue(row, column.key))"
                                        target="_blank"
                                        rel="noreferrer"
                                        class="font-semibold text-primary hover:underline"
                                        @click.stop
                                        >{{ linkText(String(getCellValue(row, column.key))) }}</a
                                    >
                                    <span v-else>{{ getCellText(getCellValue(row, column.key)) }}</span>
                                </slot>
                            </dd>
                        </div>
                    </dl>
                    <div v-if="hasRowActions" class="mt-3 border-t pt-3" @click.stop>
                        <slot name="row-actions" :row="row" />
                    </div>
                </article>
            </div>

            <div
                v-else
                class="rounded-lg border border-dashed px-4 py-10 text-center text-sm text-muted-foreground sm:hidden"
            >
                {{ t(props.emptyText ?? 'Belum ada data.') }}
            </div>

            <div class="hidden w-full overflow-x-auto sm:block">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="border-b text-left text-xs text-muted-foreground">
                            <th
                                v-for="column in desktopColumns"
                                :key="column.key"
                                scope="col"
                                :aria-sort="
                                    sortKey === column.key
                                        ? sortDirection === 'asc'
                                            ? 'ascending'
                                            : 'descending'
                                        : undefined
                                "
                                :class="
                                    props.headerFilters
                                        ? 'px-3 py-1 font-semibold text-foreground'
                                        : 'px-3 py-2.5 font-medium'
                                "
                                :style="{ textAlign: column.align ?? 'left' }"
                            >
                                <div
                                    class="flex items-center gap-1"
                                    :class="column.align === 'right' ? 'justify-end' : ''"
                                >
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 transition-colors hover:text-foreground"
                                        :class="
                                            props.headerFilters || sortKey === column.key
                                                ? 'text-foreground'
                                                : 'text-muted-foreground'
                                        "
                                        @click="setSort(column)"
                                    >
                                        {{ t(column.label) }}
                                        <ArrowDownUp
                                            class="size-3"
                                            :class="sortKey === column.key ? 'opacity-100' : 'opacity-30'"
                                        />
                                    </button>
                                    <DataTableFilterPopover
                                        v-if="columnFilters[column.key]?.length"
                                        :label="t('Filter by :column', { column: t(column.label) })"
                                        :filters="columnFilters[column.key]"
                                        :values="filterValues"
                                        :open="openFilterKey === column.key"
                                        class="hidden sm:inline-flex"
                                        @apply="applyFilters"
                                        @update-open="setFilterOpen(column.key, $event)"
                                    />
                                </div>
                            </th>
                            <th v-if="hasRowActions" class="px-3 py-2.5 text-right font-medium">
                                {{ t(props.actionLabel ?? 'Tindakan') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody v-if="visibleRows.length > 0">
                        <template v-for="row in visibleRows" :key="row.id">
                            <tr
                                class="border-b text-sm transition-colors last:border-0 hover:bg-muted/40"
                                :class="[
                                    props.rowClickable || hiddenDesktopColumns.length ? 'cursor-pointer' : '',
                                    desktopRowHighlightClass(row),
                                ]"
                                :tabindex="props.rowClickable || hiddenDesktopColumns.length ? 0 : undefined"
                                :aria-expanded="
                                    hiddenDesktopColumns.length ? expandedDesktopRows.includes(row.id) : undefined
                                "
                                @click="handleDesktopRowClick(row)"
                                @keydown="handleDesktopRowKeydown($event, row)"
                            >
                                <td
                                    v-for="(column, columnIndex) in desktopColumns"
                                    :key="`${row.id}-${column.key}`"
                                    class="max-w-sm px-3 py-3 align-middle break-words"
                                    :class="[
                                        column.align === 'right' ? 'text-right' : 'text-left',
                                        columnIndex === 0 ? 'font-medium' : '',
                                    ]"
                                >
                                    <slot
                                        name="cell"
                                        :row="row"
                                        :column="column"
                                        :value="getCellValue(row, column.key)"
                                    >
                                        <StatusBadge
                                            v-if="badgeCell(getCellValue(row, column.key), column.key)"
                                            :label="badgeCell(getCellValue(row, column.key), column.key)?.text ?? ''"
                                            :tone="badgeCell(getCellValue(row, column.key), column.key)?.tone"
                                        />
                                        <a
                                            v-else-if="isExternalUrl(getCellValue(row, column.key))"
                                            :href="String(getCellValue(row, column.key))"
                                            target="_blank"
                                            rel="noreferrer"
                                            class="font-semibold text-primary hover:underline"
                                            @click.stop
                                            >{{ linkText(String(getCellValue(row, column.key))) }}</a
                                        >
                                        <span v-else>{{ getCellText(getCellValue(row, column.key)) }}</span>
                                    </slot>
                                </td>
                                <td v-if="hasRowActions" class="px-3 py-3 text-right" @click.stop>
                                    <slot name="row-actions" :row="row" />
                                </td>
                            </tr>
                            <tr
                                v-if="hiddenDesktopColumns.length && expandedDesktopRows.includes(row.id)"
                                class="border-b bg-muted/20"
                            >
                                <td :colspan="desktopColumns.length + (hasRowActions ? 1 : 0)" class="px-4 py-3">
                                    <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                        <div
                                            v-for="column in hiddenDesktopColumns"
                                            :key="`${row.id}-${column.key}-hidden`"
                                            class="min-w-0"
                                        >
                                            <dt class="text-xs text-muted-foreground">{{ t(column.label) }}</dt>
                                            <dd class="mt-1 text-sm break-words">
                                                <slot
                                                    name="cell"
                                                    :row="row"
                                                    :column="column"
                                                    :value="getCellValue(row, column.key)"
                                                >
                                                    <StatusBadge
                                                        v-if="badgeCell(getCellValue(row, column.key), column.key)"
                                                        :label="
                                                            badgeCell(getCellValue(row, column.key), column.key)
                                                                ?.text ?? ''
                                                        "
                                                        :tone="
                                                            badgeCell(getCellValue(row, column.key), column.key)?.tone
                                                        "
                                                    />
                                                    <span v-else>{{ getCellText(getCellValue(row, column.key)) }}</span>
                                                </slot>
                                            </dd>
                                        </div>
                                    </dl>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                    <tbody v-else>
                        <tr>
                            <td
                                :colspan="props.columns.length + (hasRowActions ? 1 : 0)"
                                class="px-3 py-10 text-center text-sm text-muted-foreground"
                            >
                                {{ t(props.emptyText ?? 'Belum ada data.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="props.paginate" class="mt-4 flex flex-wrap items-center gap-2 border-t pt-4 text-xs sm:gap-3">
                <label v-if="props.showRowsPerPage" class="flex shrink-0 items-center gap-2 text-foreground">
                    {{ t('Items per page:') }}
                    <select
                        :id="rowsPerPageSelectId"
                        v-model="selectedRowsPerPage"
                        :aria-label="t('Items per page')"
                        class="h-8 min-w-10 rounded-md border border-input bg-background px-2 text-sm focus-visible:outline-none"
                    >
                        <option v-for="option in rowsPerPageOptions" :key="option.value" :value="option.value">
                            {{ option.value === 'all' ? t('All') : option.value }}
                        </option>
                    </select>
                </label>
                <p class="shrink-0 text-muted-foreground">
                    {{
                        t('Showing :start - :end of :total items', {
                            start: displayStart,
                            end: displayEnd,
                            total: filteredRows.length,
                        })
                    }}
                </p>
                <div class="flex-1" />
                <div class="flex flex-wrap items-center gap-1">
                    <nav class="flex flex-wrap items-center gap-1" :aria-label="t('Pagination')">
                        <button
                            type="button"
                            class="inline-flex h-8 items-center gap-1 rounded-md border border-border bg-background px-3 text-sm font-medium text-foreground transition hover:bg-muted disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="currentPage <= 1"
                            @click="currentPage -= 1"
                        >
                            <ChevronLeft class="size-4" /> {{ t('Previous') }}
                        </button>
                        <template v-for="(item, index) in paginationItems" :key="`${item}-${index}`">
                            <span
                                v-if="item === 'ellipsis'"
                                class="inline-flex h-8 w-7 items-center justify-center text-muted-foreground"
                            >
                                …
                            </span>
                            <button
                                v-else
                                type="button"
                                class="inline-flex h-8 min-w-8 shrink-0 items-center justify-center rounded-md border px-3 text-sm transition"
                                :class="[
                                    item === currentPage
                                        ? 'border-primary bg-primary text-primary-foreground'
                                        : 'border-border bg-background text-foreground hover:bg-muted',
                                ]"
                                :aria-label="t('Halaman :page', { page: item })"
                                :aria-current="item === currentPage ? 'page' : undefined"
                                @click="currentPage = item"
                            >
                                {{ item }}
                            </button>
                        </template>
                        <button
                            type="button"
                            class="inline-flex h-8 items-center gap-1 rounded-md border border-border bg-background px-3 text-sm font-medium text-foreground transition hover:bg-muted disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="currentPage >= totalPages"
                            @click="currentPage += 1"
                        >
                            {{ t('Next') }} <ChevronRight class="size-4" />
                        </button>
                    </nav>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
