<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import FormInputField from '@/components/forms/FormInputField.vue';
import FormSelectField from '@/components/forms/FormSelectField.vue';
import DataTable from '@/components/shared/DataTable.vue';
import FormModal from '@/components/shared/FormModal.vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import WeeklyScheduleBoard from '@/features/training/components/WeeklyScheduleBoard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { destroy as trainingHolidayDestroy, store as trainingHolidayStore } from '@/routes/admin/training-holidays';
import { index as trainingScheduleIndex } from '@/routes/training-schedule';
import type { BreadcrumbItem } from '@/types';
import type { TableColumn, TableRow } from '@/types/resource-table';
import type { SelectOption, TrainingHolidayRecord, WeeklySchedule } from '@/types/training';

const props = withDefaults(
    defineProps<{
        title?: string;
        subtitle?: string;
        isAdmin?: boolean;
        canManageSchedule?: boolean;
        currentCoachId?: string | null;
        weekRange?: { from: string; to: string };
        weeklySchedules?: WeeklySchedule[];
        holidays?: TrainingHolidayRecord[];
        branchOptions?: SelectOption[];
        selectedBranch?: string | null;
        groupOptions?: SelectOption[];
        coachOptions?: SelectOption[];
        athleteOptions?: SelectOption[];
    }>(),
    {
        title: 'Jadwal Latihan',
        subtitle: 'Jadwal latihan rutin Rhino Fighter',
        isAdmin: false,
        canManageSchedule: false,
        currentCoachId: null,
        weekRange: () => ({ from: '', to: '' }),
        weeklySchedules: () => [],
        holidays: () => [],
        branchOptions: () => [],
        selectedBranch: null,
        groupOptions: () => [],
        coachOptions: () => [],
        athleteOptions: () => [],
    },
);

const showHolidayModal = ref(false);
const holidayForm = useForm({
    holiday_date: '',
    branch_id: '',
    name: '',
    notes: '',
});

function openHolidayModal(): void {
    holidayForm.reset();
    holidayForm.clearErrors();
    showHolidayModal.value = true;
}

function saveHoliday(): void {
    holidayForm.post(trainingHolidayStore.url(), {
        preserveScroll: true,
        onSuccess: () => {
            showHolidayModal.value = false;
            holidayForm.reset();
        },
    });
}

function removeHoliday(uuid: string): void {
    router.delete(trainingHolidayDestroy.url(uuid), { preserveScroll: true });
}

const { t } = useI18n();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: t('Beranda'), href: dashboard.url() },
    { title: t(props.title), href: trainingScheduleIndex.url() },
]);
const scheduleView = ref<'cards' | 'table'>('cards');
const selectedBranch = ref(props.selectedBranch ?? '');
function filterBranch(value: string | number | string[]): void {
    selectedBranch.value = Array.isArray(value) ? String(value[0] ?? '') : String(value);
    router.get(trainingScheduleIndex.url(), selectedBranch.value ? { branch_id: selectedBranch.value } : {}, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}
const scheduleColumns = computed<TableColumn[]>(() => [
    { key: 'title', label: t('Jadwal'), mobileVisible: true },
    { key: 'day_label', label: t('Hari'), mobileVisible: true },
    { key: 'time', label: t('Waktu'), mobileVisible: true },
    { key: 'location_display', label: t('Lokasi') },
    { key: 'session_type_display', label: t('Tipe'), desktopVisible: false },
    { key: 'group_display', label: t('Kelas') },
    { key: 'participant_display', label: t('Atlet') },
    { key: 'status', label: t('Status'), mobileVisible: true },
]);

const holidayTableRows = computed<TableRow[]>(() =>
    props.holidays.map((holiday) => ({
        id: `HOL-${holiday.uuid}`,
        title: holiday.name,
        day_label: holiday.holiday_date,
        time: t('Hari Libur'),
        location_display: holiday.branch || t('Semua cabang'),
        session_type_display: holiday.notes || '-',
        group_display: '-',
        participant_display: '-',
        status: 'HOLIDAY',
    })),
);

const scheduleTableRows = computed<TableRow[]>(() => [
    ...props.weeklySchedules.map((schedule) => ({
        id: `WS-${schedule.id}`,
        title: schedule.title,
        day_label: schedule.day_label ?? '-',
        time: `${schedule.start_time || '--:--'}–${schedule.end_time || '--:--'}`,
        location_display: schedule.location || schedule.branch || '-',
        session_type_display: String(schedule.session_type ?? 'reguler').replaceAll('_', ' '),
        group_display: schedule.group || t('Semua kelas'),
        participant_display: schedule.child || schedule.athletes || schedule.dedicated_athlete || '-',
        status: schedule.is_active === false ? 'INACTIVE' : 'ACTIVE',
    })),
    ...holidayTableRows.value,
]);
</script>

<template>
    <Head :title="t(props.title)" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex w-full min-w-0 flex-1 flex-col gap-5 py-3 sm:py-4 md:py-6">
            <div v-if="props.canManageSchedule" class="flex min-w-0 flex-col gap-3 lg:flex-row lg:items-end">
                <FormSelectField
                    id="schedule-branch-filter"
                    class="min-w-0 flex-1"
                    :model-value="selectedBranch"
                    :label="t('Pilih dojang')"
                    :options="[{ value: '', label: t('Semua dojang') }, ...props.branchOptions]"
                    @update:model-value="filterBranch"
                />
                <div class="inline-flex h-10 shrink-0 items-center rounded-lg border bg-muted/50 p-1">
                    <button
                        type="button"
                        class="h-8 rounded-md px-3 text-sm font-medium transition"
                        :class="
                            scheduleView === 'cards'
                                ? 'bg-background text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="scheduleView = 'cards'"
                    >
                        {{ t('Kartu') }}
                    </button>
                    <button
                        type="button"
                        class="h-8 rounded-md px-3.5 text-sm font-medium transition"
                        :class="
                            scheduleView === 'table'
                                ? 'bg-background text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="scheduleView = 'table'"
                    >
                        {{ t('Tabel') }}
                    </button>
                </div>
                <Button
                    v-if="props.isAdmin"
                    type="button"
                    size="sm"
                    variant="outline"
                    class="h-10 w-full lg:w-auto"
                    @click="openHolidayModal"
                >
                    <Plus class="mr-1 size-4" /> {{ t('Tambah Hari Libur') }}
                </Button>
            </div>

            <WeeklyScheduleBoard
                v-if="!props.canManageSchedule || scheduleView === 'cards'"
                :schedules="props.weeklySchedules"
                :holidays="props.holidays"
                :can-manage="props.canManageSchedule"
                :can-manage-holiday="props.isAdmin"
                :show-management-hint="false"
                :title="t(props.title)"
                :subtitle="t(props.subtitle)"
                @remove-holiday="removeHoliday"
            />

            <DataTable
                v-if="props.canManageSchedule && scheduleView === 'table'"
                :title="t(props.title)"
                :description="t(props.subtitle)"
                :columns="scheduleColumns"
                :rows="scheduleTableRows"
                searchable
                filterable
                :search-placeholder="t('Cari jadwal latihan...')"
                :empty-text="t('Belum ada jadwal latihan.')"
            >
                <template #row-actions="{ row }">
                    <Button
                        v-if="props.isAdmin && String(row.id).startsWith('HOL-')"
                        type="button"
                        size="sm"
                        variant="ghost"
                        :title="t('Hapus hari libur')"
                        @click="removeHoliday(String(row.id).slice(4))"
                    >
                        <Trash2 class="size-4 text-destructive" />
                    </Button>
                </template>
            </DataTable>

        </div>

        <FormModal :open="showHolidayModal" max-width-class="max-w-lg" @close="showHolidayModal = false">
            <form class="grid gap-4" @submit.prevent="saveHoliday">
                <div>
                    <h2 class="text-lg font-semibold">Tambah Hari Libur Latihan</h2>
                    <p class="text-xs text-muted-foreground">
                        Pada tanggal ini, jadwal rutin akan dilewati. Sesi pada tanggal tersebut yang belum dimulai akan
                        dibatalkan otomatis.
                    </p>
                </div>
                <FormInputField
                    id="holiday-name"
                    v-model="holidayForm.name"
                    label="Nama hari libur"
                    placeholder="Contoh: Libur Hari Raya"
                    :error="holidayForm.errors.name"
                    required
                />
                <FormInputField
                    id="holiday-date"
                    v-model="holidayForm.holiday_date"
                    label="Tanggal"
                    type="date"
                    :error="holidayForm.errors.holiday_date"
                    required
                />
                <FormSelectField
                    id="holiday-branch"
                    v-model="holidayForm.branch_id"
                    label="Cabang (kosongkan untuk semua cabang)"
                    :options="[{ value: '', label: 'Semua cabang' }, ...props.branchOptions]"
                    :error="holidayForm.errors.branch_id"
                />
                <FormInputField
                    id="holiday-notes"
                    v-model="holidayForm.notes"
                    label="Catatan (opsional)"
                    :error="holidayForm.errors.notes"
                />
                <div class="flex justify-end gap-2">
                    <Button type="button" variant="outline" @click="showHolidayModal = false">Batal</Button>
                    <Button type="submit" :disabled="holidayForm.processing">
                        {{ holidayForm.processing ? 'Menyimpan...' : 'Simpan Hari Libur' }}
                    </Button>
                </div>
            </form>
        </FormModal>
    </AppLayout>
</template>
