<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { CalendarDays, Clock3, Download, MapPin, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import FormInputField from '@/components/forms/FormInputField.vue';
import FormSelectField from '@/components/forms/FormSelectField.vue';
import DataTable from '@/components/shared/DataTable.vue';
import FormModal from '@/components/shared/FormModal.vue';
import PageSection from '@/components/shared/PageSection.vue';
import StatCard from '@/components/shared/StatCard.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';
import type { AttendanceReportPeriod, AttendanceReportRowDetail } from '@/types/admin-feature';
import type {
    Metric,
    SelectOption,
    StatusTone,
    TableBadgeCell,
    TableColumn,
    TableFilter,
    TableRow,
} from '@/types/resource-table';

type TriageFilter = 'all' | 'absent' | 'late_excused' | 'attention';

const props = withDefaults(
    defineProps<{
        mode: 'attendance' | 'instructor-attendance';
        title: string;
        subtitle: string;
        columns?: string[];
        rows?: Record<string, string>[];
        details?: Record<string, AttendanceReportRowDetail>;
        emptyText?: string;
        roleAccess?: string;
        period: AttendanceReportPeriod;
        manualCoachAttendanceUrl?: string;
        coachOptions?: SelectOption[];
        sessionOptions?: SelectOption[];
    }>(),
    {
        columns: () => [],
        rows: () => [],
        details: () => ({}),
        emptyText: 'Tidak ada data',
        coachOptions: () => [],
        sessionOptions: () => [],
    },
);

const { t } = useI18n();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Beranda', href: dashboard.url() },
    { title: props.title, href: window.location.pathname },
];
const attendanceMonth = ref(props.period.month);
const attendanceRangeStart = ref(props.period.from);
const attendanceRangeEnd = ref(props.period.to);
const showManualCoachForm = ref(false);
const manualCoachForm = useForm({ coach_id: '', training_session_id: '', status: 'TEACH' });
const triageFilter = ref<TriageFilter>('all');
const selectedDetail = ref<{
    name: string;
    subtitle: string;
    status: string;
    detail: AttendanceReportRowDetail;
} | null>(null);

const isCoachReport = computed(() => props.mode === 'instructor-attendance');
const reportColumns = computed<TableColumn[]>(() => props.columns.map((column) => ({ key: column, label: column })));

const allRows = computed<TableRow[]>(() =>
    props.rows.map((row, index) => ({
        id: String(row.row_id ?? row.No ?? row.ID ?? row.Id ?? row.Coach ?? row.Atlet ?? index),
        ...row,
    })),
);

function numValue(row: TableRow, key: string): number {
    return Number(row[key] ?? 0);
}

function detailForRow(row: TableRow): AttendanceReportRowDetail | null {
    const key = String(row.row_id ?? row.id ?? '');
    return props.details[key] ?? null;
}

const totalAthleteSessions = computed(() => allRows.value.reduce((sum, row) => sum + numValue(row, 'Total'), 0));
const totalPresent = computed(() => allRows.value.reduce((sum, row) => sum + numValue(row, 'Hadir'), 0));
const totalLate = computed(() => allRows.value.reduce((sum, row) => sum + numValue(row, 'Terlambat'), 0));
const totalExcused = computed(() => allRows.value.reduce((sum, row) => sum + numValue(row, 'Izin'), 0));
const totalSick = computed(() => allRows.value.reduce((sum, row) => sum + numValue(row, 'Sakit'), 0));
const totalAlpha = computed(() => allRows.value.reduce((sum, row) => sum + numValue(row, 'Alpha'), 0));
const overallAthleteRate = computed(() =>
    totalAthleteSessions.value > 0
        ? Math.round(((totalPresent.value + totalLate.value) / totalAthleteSessions.value) * 100)
        : 0,
);
const athletesWithAlphaCount = computed(() => allRows.value.filter((row) => numValue(row, 'Alpha') > 0).length);
const athletesWithLateOrExcusedCount = computed(
    () =>
        allRows.value.filter(
            (row) => numValue(row, 'Terlambat') > 0 || numValue(row, 'Izin') > 0 || numValue(row, 'Sakit') > 0,
        ).length,
);
const attentionAthletesCount = computed(
    () => allRows.value.filter((row) => String(row.Status ?? '') === 'Perlu Perhatian').length,
);
const attentionOrWatchCount = computed(
    () => allRows.value.filter((row) => ['Perlu Perhatian', 'Perlu Pantau'].includes(String(row.Status ?? ''))).length,
);

const totalCoachRecords = computed(() =>
    allRows.value.reduce((total, row) => total + numValue(row, 'Total Catatan'), 0),
);
const totalTeachingRecords = computed(() => allRows.value.reduce((total, row) => total + numValue(row, 'Mengajar'), 0));
const totalNotTeachingRecords = computed(() =>
    allRows.value.reduce((total, row) => total + numValue(row, 'Tidak Mengajar'), 0),
);
const coachTeachingRate = computed(() =>
    totalCoachRecords.value > 0 ? Math.round((totalTeachingRecords.value / totalCoachRecords.value) * 100) : 0,
);
const activeCoachesWithRecords = computed(
    () => allRows.value.filter((row) => numValue(row, 'Total Catatan') > 0).length,
);
const coachesWithMissedCount = computed(
    () => allRows.value.filter((row) => numValue(row, 'Tidak Mengajar') > 0).length,
);

const summaryMetrics = computed<Metric[]>(() => {
    if (isCoachReport.value) {
        return [
            {
                label: 'Tingkat Mengajar',
                value: `${coachTeachingRate.value}%`,
                detail: `${totalTeachingRecords.value} dari ${totalCoachRecords.value} sesi tercatat`,
                tone: totalCoachRecords.value === 0 ? 'neutral' : coachTeachingRate.value >= 85 ? 'success' : 'warning',
            },
            {
                label: 'Sesi Mengajar',
                value: `${totalTeachingRecords.value} sesi`,
                detail: `${activeCoachesWithRecords.value} coach aktif tercatat`,
                tone: 'success',
            },
            {
                label: 'Tidak Mengajar',
                value: `${totalNotTeachingRecords.value} sesi`,
                detail: `${coachesWithMissedCount.value} coach tercatat tidak mengajar`,
                tone: totalNotTeachingRecords.value > 0 ? 'danger' : 'neutral',
            },
            {
                label: 'Total Coach',
                value: `${allRows.value.length} coach`,
                detail: 'Terdaftar pada periode laporan ini',
                tone: 'info',
            },
        ];
    }

    const lateAndExcusedCount = totalLate.value + totalExcused.value + totalSick.value;

    return [
        {
            label: 'Rata-rata Kehadiran',
            value: `${overallAthleteRate.value}%`,
            detail: `${totalPresent.value + totalLate.value} hadir dari ${totalAthleteSessions.value} sesi tercatat`,
            tone:
                totalAthleteSessions.value === 0
                    ? 'neutral'
                    : overallAthleteRate.value >= 85
                      ? 'success'
                      : overallAthleteRate.value >= 70
                        ? 'warning'
                        : 'danger',
        },
        {
            label: 'Tidak Hadir (Alpha)',
            value: `${totalAlpha.value} sesi`,
            detail: `${athletesWithAlphaCount.value} atlet memiliki catatan alpha`,
            tone: totalAlpha.value > 0 ? 'danger' : 'success',
        },
        {
            label: 'Terlambat & Izin',
            value: `${lateAndExcusedCount} catatan`,
            detail: `${totalLate.value} terlambat · ${totalExcused.value + totalSick.value} izin/sakit`,
            tone: lateAndExcusedCount > 0 ? 'warning' : 'neutral',
        },
        {
            label: 'Perlu Perhatian',
            value: `${attentionAthletesCount.value} atlet`,
            detail: 'Tingkat kehadiran < 70% pada periode ini',
            tone: attentionAthletesCount.value > 0 ? 'danger' : 'success',
        },
    ];
});

const triagePills = computed<Array<{ key: TriageFilter; label: string; count: number; dotClass?: string }>>(() => {
    if (isCoachReport.value) {
        return [
            { key: 'all', label: 'Semua', count: allRows.value.length },
            {
                key: 'absent',
                label: 'Tidak Mengajar',
                count: coachesWithMissedCount.value,
                dotClass: coachesWithMissedCount.value > 0 ? 'bg-rose-500' : undefined,
            },
            {
                key: 'attention',
                label: 'Perlu Perhatian',
                count: attentionOrWatchCount.value,
                dotClass: attentionOrWatchCount.value > 0 ? 'bg-amber-500' : undefined,
            },
        ];
    }

    return [
        { key: 'all', label: 'Semua', count: allRows.value.length },
        {
            key: 'absent',
            label: 'Ada Alpha',
            count: athletesWithAlphaCount.value,
            dotClass: athletesWithAlphaCount.value > 0 ? 'bg-rose-500' : undefined,
        },
        {
            key: 'late_excused',
            label: 'Terlambat / Izin',
            count: athletesWithLateOrExcusedCount.value,
            dotClass: athletesWithLateOrExcusedCount.value > 0 ? 'bg-amber-500' : undefined,
        },
        {
            key: 'attention',
            label: 'Perlu Perhatian',
            count: attentionOrWatchCount.value,
            dotClass: attentionOrWatchCount.value > 0 ? 'bg-rose-500' : undefined,
        },
    ];
});

const reportRows = computed<TableRow[]>(() =>
    allRows.value
        .filter((row) => {
            if (triageFilter.value === 'all') return true;
            if (triageFilter.value === 'absent') {
                return isCoachReport.value ? numValue(row, 'Tidak Mengajar') > 0 : numValue(row, 'Alpha') > 0;
            }
            if (triageFilter.value === 'late_excused') {
                return numValue(row, 'Terlambat') > 0 || numValue(row, 'Izin') > 0 || numValue(row, 'Sakit') > 0;
            }
            return ['Perlu Perhatian', 'Perlu Pantau'].includes(String(row.Status ?? ''));
        })
        .map((row) => {
            const missed = isCoachReport.value ? numValue(row, 'Tidak Mengajar') : numValue(row, 'Alpha');
            const status = String(row.Status ?? '');
            let highlight: 'danger' | 'warning' | null = null;
            if (status === 'Perlu Perhatian' || missed >= 3) {
                highlight = 'danger';
            } else if (missed >= 1 || status === 'Perlu Pantau') {
                highlight = 'warning';
            }

            return highlight ? { ...row, _highlight: highlight } : row;
        }),
);

const exportUrl = computed(() => {
    const url = new URL(props.period.exportUrl, window.location.origin);
    url.searchParams.set('from', attendanceRangeStart.value);
    url.searchParams.set('to', attendanceRangeEnd.value);
    if (attendanceMonth.value) url.searchParams.set('month', attendanceMonth.value);
    return `${url.pathname}?${url.searchParams.toString()}`;
});

const reportFilters = computed<TableFilter[]>(() => {
    const filters: TableFilter[] = [];
    if (!isCoachReport.value) {
        filters.push({
            key: 'branch',
            label: 'Cabang',
            type: 'select',
            placeholder: 'Semua cabang',
            accessor: (row) => String(row.Cabang ?? ''),
        });
        filters.push({
            key: 'class',
            label: 'Kelas',
            type: 'select',
            placeholder: 'Semua kelas',
            accessor: (row) => String(row.Kelas ?? ''),
        });
    } else {
        filters.push({ key: 'coach', label: 'Coach', type: 'select', columnKey: 'Coach', placeholder: 'Semua coach' });
    }
    filters.push({ key: 'status', label: 'Status', type: 'select', columnKey: 'Status', placeholder: 'Semua status' });
    return filters;
});

function cellText(value: unknown): string {
    if (value && typeof value === 'object' && 'text' in value) return String((value as TableBadgeCell).text);
    return String(value ?? '-');
}

function isStatusColumn(key: string): boolean {
    return key.toLowerCase().includes('status');
}

function attendanceTone(value: unknown): StatusTone {
    const status = cellText(value).trim().toUpperCase();
    if (['PRESENT', 'HADIR', 'TEACH', 'MENGAJAR', 'APPROVED', 'BAIK'].includes(status)) return 'success';
    if (['LATE', 'TERLAMBAT', 'PENDING', 'MENUNGGU', 'PERLU PANTAU'].includes(status)) return 'warning';
    if (['EXCUSED', 'IZIN', 'SAKIT', 'SICK'].includes(status)) return 'info';
    if (['ABSENT', 'TIDAK HADIR', 'NOT_TEACH', 'TIDAK MENGAJAR', 'ALPHA', 'PERLU PERHATIAN'].includes(status)) {
        return 'danger';
    }
    return 'neutral';
}

function segmentWidth(count: number, total: number): string {
    if (total <= 0 || count <= 0) return '0%';
    return `${Math.max(Math.round((count / total) * 100), 4)}%`;
}

function formatDate(date: Date): string {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function monthRange(monthValue: string) {
    const [year, month] = monthValue.split('-').map(Number);
    if (!year || !month) return null;
    return { from: formatDate(new Date(year, month - 1, 1)), to: formatDate(new Date(year, month, 0)) };
}

function reloadPeriod(params: { month?: string; from: string; to: string }): void {
    router.get(window.location.pathname, params, { preserveScroll: true, preserveState: true });
}

function applyMonth(monthValue = attendanceMonth.value): void {
    const range = monthRange(monthValue);
    if (!range) return;
    attendanceMonth.value = monthValue;
    attendanceRangeStart.value = range.from;
    attendanceRangeEnd.value = range.to;
    reloadPeriod({ month: monthValue, ...range });
}

function applyDateRange(): void {
    reloadPeriod({ month: attendanceMonth.value, from: attendanceRangeStart.value, to: attendanceRangeEnd.value });
}

function openRowDetail(row: TableRow): void {
    const detail = detailForRow(row);
    if (!detail) return;

    const name = String(isCoachReport.value ? (row.Coach ?? '-') : (row.Atlet ?? '-'));
    const subtitle = isCoachReport.value
        ? detail.specialization && detail.specialization !== '-'
            ? detail.specialization
            : `Periode ${props.period.label}`
        : `${detail.group ?? '-'} · ${detail.branch ?? '-'}`;

    selectedDetail.value = {
        name,
        subtitle,
        status: String(row.Status ?? '-'),
        detail,
    };
}

function cancelManualCoachForm(): void {
    manualCoachForm.reset();
    manualCoachForm.clearErrors();
    showManualCoachForm.value = false;
}

function submitManualCoachAttendance(): void {
    if (!props.manualCoachAttendanceUrl) return;
    manualCoachForm.post(props.manualCoachAttendanceUrl, {
        preserveScroll: true,
        onSuccess: () => {
            manualCoachForm.reset();
            showManualCoachForm.value = false;
        },
    });
}
</script>

<template>
    <Head :title="props.title" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
            <PageSection :title="props.title" :description="props.subtitle">
                <template v-if="isCoachReport && props.manualCoachAttendanceUrl" #actions>
                    <Button type="button" @click="showManualCoachForm = true">Tambah presensi coach</Button>
                </template>

                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard v-for="metric in summaryMetrics" :key="metric.label" v-bind="metric" />
                </div>
            </PageSection>

            <FormModal
                :open="isCoachReport && showManualCoachForm"
                max-width-class="max-w-5xl"
                @close="cancelManualCoachForm"
            >
                <PageSection
                    title="Tambah presensi coach manual"
                    description="Gunakan saat catatan mengajar belum tersimpan."
                >
                    <form
                        class="grid gap-4 lg:grid-cols-[1fr_1.5fr_180px]"
                        @submit.prevent="submitManualCoachAttendance"
                    >
                        <FormSelectField
                            id="manual-coach-id"
                            v-model="manualCoachForm.coach_id"
                            label="Coach"
                            :options="props.coachOptions"
                            placeholder="Pilih coach"
                            :multiple="false"
                            :error="manualCoachForm.errors.coach_id"
                        />
                        <FormSelectField
                            id="manual-session-id"
                            v-model="manualCoachForm.training_session_id"
                            label="Sesi"
                            :options="props.sessionOptions"
                            placeholder="Pilih sesi sampai hari ini"
                            :multiple="false"
                            :error="manualCoachForm.errors.training_session_id"
                        />
                        <FormSelectField
                            id="manual-coach-status"
                            v-model="manualCoachForm.status"
                            label="Status"
                            :options="[
                                { value: 'TEACH', label: 'Mengajar' },
                                { value: 'NOT_TEACH', label: 'Tidak Mengajar' },
                            ]"
                            :multiple="false"
                            :error="manualCoachForm.errors.status"
                        />
                        <div class="flex gap-2 lg:col-span-3">
                            <Button type="submit" :disabled="manualCoachForm.processing">Simpan</Button>
                            <Button type="button" variant="outline" @click="cancelManualCoachForm">Batal</Button>
                        </div>
                    </form>
                </PageSection>
            </FormModal>

            <section class="min-w-0 space-y-4 rounded-xl border bg-card p-4 shadow-sm sm:p-5">
                <div class="grid min-w-0 gap-3 sm:grid-cols-2 xl:grid-cols-[200px_1fr_1fr_auto]">
                    <label class="grid gap-1 text-sm font-semibold">
                        Bulan
                        <input
                            v-model="attendanceMonth"
                            type="month"
                            class="h-10 w-full rounded-lg border bg-background px-3 text-sm"
                            @change="applyMonth()"
                        />
                    </label>
                    <FormInputField
                        id="attendance-range-start"
                        v-model="attendanceRangeStart"
                        label="Dari"
                        type="date"
                        @update:model-value="applyDateRange"
                    />
                    <FormInputField
                        id="attendance-range-end"
                        v-model="attendanceRangeEnd"
                        label="Sampai"
                        type="date"
                        @update:model-value="applyDateRange"
                    />
                    <div class="flex items-end sm:justify-end">
                        <a
                            :href="exportUrl"
                            class="inline-flex h-10 w-full items-center justify-center rounded-md bg-primary px-4 text-sm font-semibold text-primary-foreground shadow-xs transition hover:bg-primary/90 sm:w-auto"
                        >
                            <Download class="mr-2 size-4" />Export
                        </a>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 border-t pt-3">
                    <span class="mr-1 text-xs font-semibold text-muted-foreground uppercase">Filter cepat:</span>
                    <button
                        v-for="pill in triagePills"
                        :key="pill.key"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold transition"
                        :class="
                            triageFilter === pill.key
                                ? 'border-primary bg-primary text-primary-foreground shadow-xs'
                                : 'border-border bg-background text-foreground hover:bg-muted'
                        "
                        @click="triageFilter = pill.key"
                    >
                        <span
                            v-if="pill.dotClass && triageFilter !== pill.key"
                            :class="['size-2 rounded-full', pill.dotClass]"
                        />
                        <span>{{ pill.label }}</span>
                        <span
                            class="rounded-full px-1.5 py-0.5 text-[10px] leading-none font-bold"
                            :class="
                                triageFilter === pill.key
                                    ? 'bg-primary-foreground/20 text-primary-foreground'
                                    : 'bg-muted text-muted-foreground'
                            "
                        >
                            {{ pill.count }}
                        </span>
                    </button>
                </div>

                <DataTable
                    :title="isCoachReport ? 'Ringkasan presensi coach' : 'Detail presensi atlet'"
                    :description="`${t('Periode')}: ${props.period.label}`"
                    :columns="reportColumns"
                    :rows="reportRows"
                    :filters="reportFilters"
                    :empty-text="props.emptyText"
                    action-label="Detail"
                    filterable
                    searchable
                    :filter-columns="isCoachReport ? 2 : 3"
                    search-placeholder="Cari nama, cabang, kelas, atau status..."
                >
                    <template #cell="{ row, column, value }">
                        <div v-if="column.key === 'Atlet'" class="grid min-w-0 gap-1">
                            <span class="font-bold text-foreground">{{ row.Atlet }}</span>
                            <div class="flex flex-wrap items-center justify-end gap-1.5 sm:justify-start">
                                <span
                                    v-if="row.Kelas && row.Kelas !== '-'"
                                    class="inline-flex rounded-md border border-border bg-muted/60 px-1.5 py-0.5 text-[11px] font-medium text-foreground"
                                >
                                    {{ row.Kelas }}
                                </span>
                                <span v-if="row.Cabang && row.Cabang !== '-'" class="text-xs text-muted-foreground">
                                    {{ row.Cabang }}
                                </span>
                            </div>
                        </div>

                        <div v-else-if="column.key === 'Coach'" class="grid min-w-0 gap-1">
                            <span class="font-bold text-foreground">{{ row.Coach }}</span>
                            <span
                                v-if="detailForRow(row)?.specialization && detailForRow(row)?.specialization !== '-'"
                                class="text-xs text-muted-foreground"
                            >
                                {{ detailForRow(row)?.specialization }}
                            </span>
                        </div>

                        <div v-else-if="column.key === 'Rincian Kehadiran'" class="grid min-w-0 gap-1.5">
                            <span v-if="numValue(row, 'Total') === 0" class="text-xs text-muted-foreground">
                                Belum ada sesi tercatat
                            </span>
                            <template v-else>
                                <div class="flex flex-wrap items-center justify-end gap-1.5 sm:justify-start">
                                    <span
                                        class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-bold"
                                        :class="
                                            numValue(row, 'Alpha') > 0
                                                ? 'border-rose-300 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/70 dark:text-rose-200'
                                                : 'border-emerald-200 bg-emerald-50/70 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
                                        "
                                    >
                                        {{ row.Alpha }} Alpha
                                    </span>
                                    <span
                                        class="inline-flex items-center rounded-full border border-emerald-300 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-200"
                                    >
                                        {{ row.Hadir }} Hadir
                                    </span>
                                    <span
                                        class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-semibold"
                                        :class="
                                            numValue(row, 'Terlambat') > 0
                                                ? 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/70 dark:text-amber-200'
                                                : 'border-border/70 bg-muted/40 text-muted-foreground'
                                        "
                                    >
                                        {{ row.Terlambat }} Terlambat
                                    </span>
                                    <span
                                        class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-semibold"
                                        :class="
                                            numValue(row, 'Izin') > 0
                                                ? 'border-sky-300 bg-sky-50 text-sky-800 dark:border-sky-800 dark:bg-sky-950/70 dark:text-sky-200'
                                                : 'border-border/70 bg-muted/40 text-muted-foreground'
                                        "
                                    >
                                        {{ row.Izin }} Izin
                                    </span>
                                    <span
                                        v-if="numValue(row, 'Sakit') > 0"
                                        class="inline-flex items-center rounded-full border border-violet-300 bg-violet-50 px-2 py-0.5 text-[11px] font-semibold text-violet-800 dark:border-violet-800 dark:bg-violet-950/70 dark:text-violet-200"
                                    >
                                        {{ row.Sakit }} Sakit
                                    </span>
                                </div>
                                <div
                                    v-if="detailForRow(row)?.absent_sessions?.length"
                                    class="flex flex-wrap items-center justify-end gap-1 text-[11px] text-rose-700 sm:justify-start dark:text-rose-300"
                                >
                                    <span class="font-semibold">Absen:</span>
                                    <span
                                        v-for="(item, idx) in detailForRow(row)?.absent_sessions"
                                        :key="idx"
                                        class="rounded border border-rose-200 bg-rose-50/70 px-1.5 py-0.5 dark:border-rose-900 dark:bg-rose-950/40"
                                    >
                                        {{ item.date }} ({{ item.title }})
                                    </span>
                                    <span v-if="(detailForRow(row)?.absent_more_count ?? 0) > 0" class="font-semibold">
                                        +{{ detailForRow(row)?.absent_more_count }} lainnya
                                    </span>
                                </div>
                            </template>
                        </div>

                        <div v-else-if="column.key === 'Rincian Mengajar'" class="grid min-w-0 gap-1.5">
                            <span v-if="numValue(row, 'Total Catatan') === 0" class="text-xs text-muted-foreground">
                                Belum ada sesi tercatat
                            </span>
                            <template v-else>
                                <div class="flex flex-wrap items-center justify-end gap-1.5 sm:justify-start">
                                    <span
                                        class="inline-flex items-center rounded-full border border-emerald-300 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-200"
                                    >
                                        {{ row.Mengajar }} Mengajar
                                    </span>
                                    <span
                                        class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-bold"
                                        :class="
                                            numValue(row, 'Tidak Mengajar') > 0
                                                ? 'border-rose-300 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/70 dark:text-rose-200'
                                                : 'border-border/70 bg-muted/40 text-muted-foreground'
                                        "
                                    >
                                        {{ row['Tidak Mengajar'] }} Tidak mengajar
                                    </span>
                                </div>
                                <div
                                    v-if="detailForRow(row)?.missed_sessions?.length"
                                    class="flex flex-wrap items-center justify-end gap-1 text-[11px] text-rose-700 sm:justify-start dark:text-rose-300"
                                >
                                    <span class="font-semibold">Tidak mengajar:</span>
                                    <span
                                        v-for="(item, idx) in detailForRow(row)?.missed_sessions"
                                        :key="idx"
                                        class="rounded border border-rose-200 bg-rose-50/70 px-1.5 py-0.5 dark:border-rose-900 dark:bg-rose-950/40"
                                    >
                                        {{ item.date }} ({{ item.title }})
                                    </span>
                                    <span v-if="(detailForRow(row)?.missed_more_count ?? 0) > 0" class="font-semibold">
                                        +{{ detailForRow(row)?.missed_more_count }} lainnya
                                    </span>
                                </div>
                            </template>
                        </div>

                        <div v-else-if="column.key === 'Persentase'" class="grid w-full min-w-0 gap-1.5 sm:max-w-44">
                            <div class="flex items-baseline justify-end gap-2 sm:justify-between">
                                <span class="text-sm font-extrabold tabular-nums">{{ row.Persentase }}</span>
                                <span class="text-xs text-muted-foreground tabular-nums">
                                    {{
                                        isCoachReport
                                            ? `${row.Mengajar ?? 0} / ${row['Total Catatan'] ?? 0} sesi`
                                            : `${numValue(row, 'Hadir') + numValue(row, 'Terlambat')} / ${row.Total ?? 0} sesi`
                                    }}
                                </span>
                            </div>
                            <div
                                v-if="(isCoachReport ? numValue(row, 'Total Catatan') : numValue(row, 'Total')) > 0"
                                class="flex h-2 w-full overflow-hidden rounded-full bg-muted"
                            >
                                <template v-if="isCoachReport">
                                    <div
                                        class="bg-emerald-500"
                                        :style="{
                                            width: segmentWidth(
                                                numValue(row, 'Mengajar'),
                                                numValue(row, 'Total Catatan'),
                                            ),
                                        }"
                                    />
                                    <div
                                        class="bg-rose-500"
                                        :style="{
                                            width: segmentWidth(
                                                numValue(row, 'Tidak Mengajar'),
                                                numValue(row, 'Total Catatan'),
                                            ),
                                        }"
                                    />
                                </template>
                                <template v-else>
                                    <div
                                        class="bg-emerald-500"
                                        :style="{ width: segmentWidth(numValue(row, 'Hadir'), numValue(row, 'Total')) }"
                                    />
                                    <div
                                        class="bg-amber-400"
                                        :style="{
                                            width: segmentWidth(numValue(row, 'Terlambat'), numValue(row, 'Total')),
                                        }"
                                    />
                                    <div
                                        class="bg-sky-400"
                                        :style="{
                                            width: segmentWidth(
                                                numValue(row, 'Izin') + numValue(row, 'Sakit'),
                                                numValue(row, 'Total'),
                                            ),
                                        }"
                                    />
                                    <div
                                        class="bg-rose-500"
                                        :style="{ width: segmentWidth(numValue(row, 'Alpha'), numValue(row, 'Total')) }"
                                    />
                                </template>
                            </div>
                        </div>

                        <StatusBadge
                            v-else-if="isStatusColumn(column.key)"
                            :label="cellText(value)"
                            :tone="attendanceTone(value)"
                        />
                        <span v-else>{{ cellText(value) }}</span>
                    </template>

                    <template #row-actions="{ row }">
                        <Button
                            v-if="(detailForRow(row)?.total ?? 0) > 0"
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="openRowDetail(row)"
                        >
                            Rincian
                        </Button>
                        <span v-else class="text-xs text-muted-foreground">-</span>
                    </template>
                </DataTable>
            </section>
        </div>

        <FormModal :open="selectedDetail !== null" max-width-class="max-w-2xl" @close="selectedDetail = null">
            <div v-if="selectedDetail" class="space-y-4">
                <div class="flex items-start justify-between gap-4 border-b pb-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-bold">{{ selectedDetail.name }}</h2>
                            <StatusBadge :label="selectedDetail.status" :tone="attendanceTone(selectedDetail.status)" />
                        </div>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{ selectedDetail.subtitle }} · {{ selectedDetail.detail.rate }}% kehadiran
                        </p>
                    </div>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        aria-label="Tutup rincian"
                        @click="selectedDetail = null"
                    >
                        <X class="size-4" />
                    </Button>
                </div>

                <div class="flex flex-wrap gap-2">
                    <template v-if="isCoachReport">
                        <span
                            class="rounded-full border border-emerald-300 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-200"
                        >
                            {{ selectedDetail.detail.teach ?? 0 }} Mengajar
                        </span>
                        <span
                            class="rounded-full border border-rose-300 bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-800 dark:border-rose-800 dark:bg-rose-950/70 dark:text-rose-200"
                        >
                            {{ selectedDetail.detail.not_teach ?? 0 }} Tidak mengajar
                        </span>
                    </template>
                    <template v-else>
                        <span
                            class="rounded-full border border-rose-300 bg-rose-50 px-3 py-1 text-xs font-bold text-rose-800 dark:border-rose-800 dark:bg-rose-950/70 dark:text-rose-200"
                        >
                            {{ selectedDetail.detail.absent ?? 0 }} Alpha
                        </span>
                        <span
                            class="rounded-full border border-emerald-300 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-200"
                        >
                            {{ selectedDetail.detail.present ?? 0 }} Hadir
                        </span>
                        <span
                            class="rounded-full border border-amber-300 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 dark:border-amber-800 dark:bg-amber-950/70 dark:text-amber-200"
                        >
                            {{ selectedDetail.detail.late ?? 0 }} Terlambat
                        </span>
                        <span
                            class="rounded-full border border-sky-300 bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-800 dark:border-sky-800 dark:bg-sky-950/70 dark:text-sky-200"
                        >
                            {{ selectedDetail.detail.excused ?? 0 }} Izin
                        </span>
                        <span
                            v-if="(selectedDetail.detail.sick ?? 0) > 0"
                            class="rounded-full border border-violet-300 bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-800 dark:border-violet-800 dark:bg-violet-950/70 dark:text-violet-200"
                        >
                            {{ selectedDetail.detail.sick }} Sakit
                        </span>
                    </template>
                </div>

                <div class="max-h-96 space-y-2 overflow-y-auto pr-1">
                    <div
                        v-for="item in selectedDetail.detail.records"
                        :key="item.id"
                        class="flex flex-col gap-2 rounded-xl border bg-background p-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <p class="font-semibold text-foreground">{{ item.session }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-3 text-xs text-muted-foreground">
                                <span class="inline-flex items-center gap-1">
                                    <CalendarDays class="size-3.5" /> {{ item.date }}
                                </span>
                                <span v-if="item.time !== '-'" class="inline-flex items-center gap-1">
                                    <Clock3 class="size-3.5" /> Check-in {{ item.time }}
                                </span>
                                <span
                                    v-if="item.location_warning"
                                    class="inline-flex items-center gap-1 font-semibold text-amber-700 dark:text-amber-300"
                                >
                                    <MapPin class="size-3.5" /> Di luar radius / GPS tidak tersedia
                                </span>
                            </div>
                            <p v-if="item.notes" class="mt-1 text-xs text-muted-foreground">
                                Catatan: {{ item.notes }}
                            </p>
                        </div>
                        <StatusBadge :label="item.status" :tone="attendanceTone(item.status)" />
                    </div>
                </div>

                <div class="flex justify-end border-t pt-3">
                    <Button type="button" variant="outline" @click="selectedDetail = null">Tutup</Button>
                </div>
            </div>
        </FormModal>
    </AppLayout>
</template>
