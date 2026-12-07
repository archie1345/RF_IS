<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { CalendarOff, Plus, Trash2 } from '@lucide/vue';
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
const selectedChild = ref('');
const scheduleColumns = computed<TableColumn[]>(() => [
    { key: 'title', label: t('Jadwal') },
    { key: 'day_label', label: t('Hari') },
    { key: 'time', label: t('Waktu') },
    { key: 'location_display', label: t('Lokasi') },
    { key: 'session_type_display', label: t('Tipe') },
    { key: 'group_display', label: t('Kelas') },
    { key: 'participant_display', label: t('Atlet / Anak') },
    { key: 'status', label: t('Status') },
]);

const childFilterOptions = computed<SelectOption[]>(() => {
    const names = new Set<string>();
    props.weeklySchedules.forEach((schedule) => {
        String(schedule.child ?? '')
            .split(',')
            .map((name) => name.trim())
            .filter(Boolean)
            .forEach((name) => names.add(name));
    });

    return [
        { value: '', label: t('Semua anak') },
        ...Array.from(names)
            .sort()
            .map((name) => ({ value: name, label: name })),
    ];
});

const displayedSchedules = computed(() => {
    if (!selectedChild.value) return props.weeklySchedules;

    return props.weeklySchedules.filter((schedule) =>
        String(schedule.child ?? '')
            .split(',')
            .map((name) => name.trim())
            .includes(selectedChild.value),
    );
});

const scheduleTableRows = computed<TableRow[]>(() =>
    displayedSchedules.value.map((schedule) => ({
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
);
</script>

<template>
    <Head :title="t(props.title)" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-5 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <FormSelectField
                    v-if="childFilterOptions.length > 2"
                    id="schedule-child-filter"
                    v-model="selectedChild"
                    :label="t('Filter anak')"
                    :options="childFilterOptions"
                    :show-placeholder="false"
                    class="w-full sm:max-w-xs"
                />

                <div v-if="props.canManageSchedule" class="flex justify-end gap-2">
                    <button
                        type="button"
                        class="rounded-lg border px-4 py-2 text-sm font-bold"
                        :class="scheduleView === 'cards' ? 'bg-primary text-primary-foreground' : 'bg-card'"
                        @click="scheduleView = 'cards'"
                    >
                        {{ t('Kartu') }}
                    </button>
                    <button
                        type="button"
                        class="rounded-lg border px-4 py-2 text-sm font-bold"
                        :class="scheduleView === 'table' ? 'bg-primary text-primary-foreground' : 'bg-card'"
                        @click="scheduleView = 'table'"
                    >
                        {{ t('Tabel') }}
                    </button>
                </div>
            </div>

            <WeeklyScheduleBoard
                v-if="!props.canManageSchedule || scheduleView === 'cards'"
                :schedules="displayedSchedules"
                :can-manage="props.canManageSchedule"
                :show-management-hint="false"
                :title="t(props.title)"
                :subtitle="t(props.subtitle)"
            />

            <DataTable
                v-if="props.canManageSchedule && scheduleView === 'table'"
                :title="t(props.title)"
                :description="t(props.subtitle)"
                :columns="scheduleColumns"
                :rows="scheduleTableRows"
                searchable
                filterable
                :search-placeholder="t('Cari jadwal, kelas, pelatih, anak, atau atlet')"
                :empty-text="t('Belum ada jadwal latihan.')"
            />

            <section
                v-if="props.isAdmin || props.holidays.length > 0"
                class="grid gap-3 rounded-2xl border bg-card p-4 shadow-sm"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <CalendarOff class="size-5 text-muted-foreground" />
                        <div>
                            <h2 class="text-base font-black">{{ t('Hari Libur / Blackout Latihan') }}</h2>
                            <p class="text-xs text-muted-foreground">
                                {{ t('Tanggal libur otomatis dilewati oleh generator sesi harian 00:15.') }}
                            </p>
                        </div>
                    </div>
                    <Button v-if="props.isAdmin" type="button" size="sm" variant="outline" @click="openHolidayModal">
                        <Plus class="mr-1 size-4" /> {{ t('Tambah Hari Libur') }}
                    </Button>
                </div>

                <p v-if="props.holidays.length === 0" class="text-sm text-muted-foreground">
                    {{ t('Belum ada tanggal libur latihan terdaftar.') }}
                </p>

                <div v-else class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="holiday in props.holidays"
                        :key="holiday.uuid"
                        class="flex items-start justify-between gap-3 rounded-xl border bg-background p-3"
                    >
                        <div class="min-w-0">
                            <p class="font-bold text-foreground">{{ holiday.name }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ holiday.holiday_date }} · {{ holiday.branch }}
                            </p>
                            <p v-if="holiday.notes" class="mt-1 text-xs text-muted-foreground">{{ holiday.notes }}</p>
                        </div>
                        <Button
                            v-if="props.isAdmin"
                            type="button"
                            size="sm"
                            variant="ghost"
                            title="Hapus hari libur"
                            @click="removeHoliday(holiday.uuid)"
                        >
                            <Trash2 class="size-4 text-destructive" />
                        </Button>
                    </div>
                </div>
            </section>
        </div>

        <FormModal :open="showHolidayModal" max-width-class="max-w-lg" @close="showHolidayModal = false">
            <form class="grid gap-4" @submit.prevent="saveHoliday">
                <div>
                    <h2 class="text-lg font-black">Tambah Hari Libur Latihan</h2>
                    <p class="text-xs text-muted-foreground">
                        Sesi mingguan pada tanggal ini akan dilewati otomatis (dan sesi mendatang yang belum berjalan
                        akan dibatalkan).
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
