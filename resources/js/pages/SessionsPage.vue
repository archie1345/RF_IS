<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Plus, RotateCcw } from '@lucide/vue';
import { computed, ref } from 'vue';
import FormInputField from '@/components/forms/FormInputField.vue';
import FormSelectField from '@/components/forms/FormSelectField.vue';
import ActionButtonsRow from '@/components/shared/ActionButtonsRow.vue';
import DataTable from '@/components/shared/DataTable.vue';
import FormModal from '@/components/shared/FormModal.vue';
import PageSection from '@/components/shared/PageSection.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { useAppPopup } from '@/composables/useAppPopup';
import AppLayout from '@/layouts/AppLayout.vue';
import { routeId } from '@/lib/routeIds';
import { dashboard } from '@/routes';
import {
    attendance as sessionAttendance,
    destroy as sessionDestroy,
    index as sessionsIndex,
    join as sessionJoin,
    resetOverride as sessionResetOverride,
    store as sessionStore,
} from '@/routes/sessions';
import type { BreadcrumbItem } from '@/types';
import type { Metric, SelectOption, TableBadgeCell, TableColumn, TableFilter, TableRow } from '@/types/resource-table';
import type { SessionFilters, SessionVisibility } from './SessionsPage.types';

const props = withDefaults(
    defineProps<{
        isAdmin: boolean;
        canCreate?: boolean;
        metrics: Metric[];
        filters?: SessionFilters;
        rows: TableRow[];
        branches: SelectOption[];
        groups: SelectOption[];
        coaches?: SelectOption[];
        athletes?: SelectOption[];
    }>(),
    {
        canCreate: false,
        coaches: () => [],
        athletes: () => [],
    },
);
const popup = useAppPopup();
const showCreateModal = ref(false);
const createForm = useForm({
    title: '',
    branch_id: '',
    session_type: 'reguler',
    group_id: '',
    dedicated_athlete_id: '',
    coach_id: '',
    location: '',
    session_date: '',
    start_time: '16:00',
    end_time: '18:00',
    status: 'CONFIRMED',
});

function openCreateSession(): void {
    createForm.reset();
    createForm.clearErrors();
    createForm.session_type = 'reguler';
    createForm.start_time = '16:00';
    createForm.end_time = '18:00';
    createForm.status = 'CONFIRMED';
    showCreateModal.value = true;
}

function closeCreateSession(): void {
    showCreateModal.value = false;
    createForm.reset();
    createForm.clearErrors();
}

function saveNewSession(): void {
    if (createForm.session_type !== 'private') {
        createForm.dedicated_athlete_id = '';
    }
    createForm.post(sessionStore.url(), {
        preserveScroll: true,
        onSuccess: closeCreateSession,
    });
}

function resetSessionOverride(row: TableRow): void {
    const id = sessionIdFromRow(row);
    if (!id || row.can_manage !== true) return;
    router.post(sessionResetOverride.url(id), {}, { preserveScroll: true });
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Beranda', href: dashboard.url() },
    { title: 'Sesi Latihan', href: sessionsIndex.url() },
];

const columns: TableColumn[] = [
    { key: 'session', label: 'Session' },
    { key: 'branch', label: 'Branch' },
    { key: 'group', label: 'Group' },
    { key: 'coach', label: 'Coach' },
    { key: 'schedule', label: 'Schedule' },
    { key: 'status', label: 'Status' },
];

const sessionTableFilters: TableFilter[] = [
    {
        key: 'branch',
        label: 'Branch',
        type: 'select',
        columnKey: 'branch',
        placeholder: 'All branches',
        searchPlaceholder: 'Search branch...',
    },
    {
        key: 'group',
        label: 'Group',
        type: 'select',
        columnKey: 'group',
        placeholder: 'All groups',
        searchPlaceholder: 'Search group...',
    },
    {
        key: 'coach',
        label: 'Coach',
        type: 'select',
        columnKey: 'coach',
        placeholder: 'All coaches',
        searchPlaceholder: 'Search coach...',
    },
    {
        key: 'status',
        label: 'Status',
        type: 'select',
        columnKey: 'status',
        placeholder: 'All statuses',
        searchPlaceholder: 'Search status...',
    },
];

const effectiveFilters = computed<{
    visibility: SessionVisibility;
    archived_count: number;
    upcoming_count: number;
    all_count: number;
}>(() => {
    const fallbackCount = props.rows.length;
    const visibility = props.filters?.visibility === 'past' ? 'archived' : (props.filters?.visibility ?? 'upcoming');

    return {
        visibility,
        archived_count: props.filters?.archived_count ?? props.filters?.past_count ?? 0,
        upcoming_count: props.filters?.upcoming_count ?? fallbackCount,
        all_count: props.filters?.all_count ?? fallbackCount,
    };
});

const visibilityOptions: Array<{
    value: SessionVisibility;
    label: string;
    countKey: 'upcoming_count' | 'archived_count' | 'all_count';
}> = [
    { value: 'upcoming', label: 'Upcoming', countKey: 'upcoming_count' },
    { value: 'archived', label: 'Archived', countKey: 'archived_count' },
    { value: 'all', label: 'All', countKey: 'all_count' },
];

function sessionIdFromRow(row: TableRow): string | null {
    if (row.uuid) return String(row.uuid);
    const id = routeId(row.session_id ?? row.id);
    return id === null ? null : String(id);
}

function setVisibility(visibility: SessionVisibility): void {
    router.get(
        sessionsIndex.url(),
        { visibility },
        {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        },
    );
}

async function removeSession(row: TableRow): Promise<void> {
    const id = sessionIdFromRow(row);
    if (!id || row.can_manage !== true) return;

    const confirmed = await popup.confirm({
        title: 'Hapus sesi latihan?',
        message:
            'Sesi yang dihasilkan ini akan dihapus. Riwayat terkait dapat memblokir penghapusan dan harus ditangani melalui halaman attendance sesi.',
        tone: 'danger',
        confirmLabel: 'Hapus sesi',
    });
    if (!confirmed) return;

    router.delete(sessionDestroy.url(id), { preserveScroll: true });
}

const now = new Date();
const todayIso = [
    now.getFullYear(),
    String(now.getMonth() + 1).padStart(2, '0'),
    String(now.getDate()).padStart(2, '0'),
].join('-');

const highlightedRows = computed<TableRow[]>(() =>
    props.rows.map((row) => {
        let highlight: 'today' | 'warning' | null = null;
        if (row.status_value === 'NEEDS_ASSISTANT') {
            highlight = 'warning';
        } else if (row.session_date === todayIso && row.status_value !== 'CANCELED') {
            highlight = 'today';
        }
        return highlight ? { ...row, _highlight: highlight } : row;
    }),
);

function badgeCellFromValue(value: unknown): TableBadgeCell | null {
    return typeof value === 'object' && value !== null && 'kind' in value && value.kind === 'badge'
        ? (value as TableBadgeCell)
        : null;
}

function sessionTypeTag(row: TableRow): string | null {
    const raw = String(row.session_type ?? '').trim();
    if (!raw || ['reguler', 'regular'].includes(raw.toLowerCase())) return null;
    return raw.replace(/_/g, ' ');
}

function joinSession(row: TableRow): void {
    const id = sessionIdFromRow(row);
    if (!id || row.can_join !== true) return;
    router.post(sessionJoin.url(id), {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Sesi Latihan" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageSection
                title="Session"
                description="Sessions are generated from Admin → Training classes or created ad-hoc for special training."
            >
                <template #actions>
                    <Button v-if="props.canCreate" type="button" @click="openCreateSession">
                        <Plus class="mr-2 size-4" />
                        Buat Sesi Ad-Hoc
                    </Button>
                </template>
            </PageSection>

            <div class="grid gap-6">
                <section
                    class="rounded-2xl border border-l-4 border-border/80 border-l-brand-blue bg-card p-4 shadow-sm"
                >
                    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                        <div>
                            <h2 class="text-base font-black">Session visibility</h2>
                            <p class="text-sm text-muted-foreground">
                                Default view shows today and future sessions. Archived stores finished sessions and
                                completed one-day classes.
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <Button
                                v-for="option in visibilityOptions"
                                :key="option.value"
                                type="button"
                                size="sm"
                                :variant="effectiveFilters.visibility === option.value ? 'default' : 'outline'"
                                @click="setVisibility(option.value)"
                            >
                                {{ option.label }} ({{ effectiveFilters[option.countKey] }})
                            </Button>
                        </div>
                    </div>
                </section>

                <DataTable
                    title="Session lineup"
                    description="Manage assigned sessions or join sessions that need assistant-coach coverage."
                    :columns="columns"
                    :rows="highlightedRows"
                    :filters="sessionTableFilters"
                    filterable
                    searchable
                    search-placeholder="Search all session columns"
                    action-label="Actions"
                >
                    <template #cell="{ row, column, value }">
                        <div v-if="column.key === 'session'" class="grid gap-1">
                            <span class="font-semibold text-foreground">{{ value }}</span>
                            <div class="flex flex-wrap gap-1">
                                <span
                                    v-if="row.session_date === todayIso"
                                    class="inline-flex items-center rounded-full border border-sky-300 bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-sky-800 dark:border-sky-800 dark:bg-sky-950/70 dark:text-sky-200"
                                >
                                    Hari ini
                                </span>
                                <span
                                    v-if="row.is_manually_overridden === true"
                                    class="inline-flex items-center rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-800 dark:border-amber-800 dark:bg-amber-950/70 dark:text-amber-200"
                                >
                                    Override manual
                                </span>
                                <span
                                    v-if="sessionTypeTag(row)"
                                    class="inline-flex items-center rounded-full border border-violet-300 bg-violet-50 px-2 py-0.5 text-[10px] font-bold text-violet-800 uppercase dark:border-violet-800 dark:bg-violet-950/70 dark:text-violet-200"
                                >
                                    {{ sessionTypeTag(row) }}
                                </span>
                            </div>
                        </div>
                        <StatusBadge
                            v-else-if="badgeCellFromValue(value)"
                            :label="badgeCellFromValue(value)!.text"
                            :tone="badgeCellFromValue(value)!.tone"
                        />
                        <span v-else>{{ value }}</span>
                    </template>
                    <template #row-actions="{ row }">
                        <ActionButtonsRow>
                            <Button
                                v-if="row.can_manage === true && sessionIdFromRow(row)"
                                as-child
                                size="sm"
                                variant="outline"
                            >
                                <Link :href="sessionAttendance.url(sessionIdFromRow(row)!)">Edit</Link>
                            </Button>
                            <Button v-if="row.can_join === true" size="sm" variant="default" @click="joinSession(row)">
                                Join
                            </Button>
                            <Button
                                v-if="
                                    row.can_manage === true &&
                                    row.is_manually_overridden === true &&
                                    row.has_weekly_schedule === true
                                "
                                size="sm"
                                variant="outline"
                                @click="resetSessionOverride(row)"
                            >
                                <RotateCcw class="mr-1 size-3.5" /> Reset ke Jadwal
                            </Button>
                            <Button
                                v-if="row.can_manage === true"
                                size="sm"
                                variant="destructive"
                                @click="removeSession(row)"
                            >
                                Delete
                            </Button>
                            <span
                                v-if="row.can_manage !== true && row.can_join !== true"
                                class="px-2 py-1 text-xs text-muted-foreground"
                            >
                                View only
                            </span>
                        </ActionButtonsRow>
                    </template>
                </DataTable>
            </div>
        </div>

        <FormModal :open="showCreateModal" max-width-class="max-w-2xl" @close="closeCreateSession">
            <PageSection
                title="Buat Sesi Latihan Ad-Hoc"
                description="Tambahkan sesi di luar jadwal mingguan rutin atau sesi khusus cabang/privat."
            >
                <form class="grid gap-4" @submit.prevent="saveNewSession">
                    <FormInputField
                        id="new-session-title"
                        v-model="createForm.title"
                        label="Nama sesi"
                        placeholder="Contoh: Sparring Persiapan Kejuaraan"
                        :error="createForm.errors.title"
                        required
                    />
                    <div class="grid gap-4 md:grid-cols-2">
                        <FormSelectField
                            id="new-session-branch"
                            v-model="createForm.branch_id"
                            label="Cabang"
                            :options="props.branches"
                            placeholder="Pilih cabang"
                            :error="createForm.errors.branch_id"
                            required
                        />
                        <FormSelectField
                            id="new-session-type"
                            v-model="createForm.session_type"
                            label="Tipe sesi"
                            :options="[
                                { value: 'reguler', label: 'Reguler' },
                                { value: 'prestasi', label: 'Prestasi' },
                                { value: 'pemula', label: 'Pemula' },
                                { value: 'sparring', label: 'Sparring' },
                                { value: 'private', label: 'Private' },
                            ]"
                            :error="createForm.errors.session_type"
                        />
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <FormSelectField
                            id="new-session-group"
                            v-model="createForm.group_id"
                            label="Kelas (opsional)"
                            :options="props.groups"
                            placeholder="Semua kelas"
                            :error="createForm.errors.group_id"
                        />
                        <FormSelectField
                            v-if="props.isAdmin"
                            id="new-session-coach"
                            v-model="createForm.coach_id"
                            label="Pelatih utama"
                            :options="props.coaches"
                            placeholder="Pilih pelatih"
                            :error="createForm.errors.coach_id"
                        />
                    </div>
                    <FormSelectField
                        v-if="createForm.session_type === 'private' && !createForm.group_id"
                        id="new-session-athlete"
                        v-model="createForm.dedicated_athlete_id"
                        label="Atlet Private"
                        :options="props.athletes"
                        placeholder="Pilih atlet"
                        :error="createForm.errors.dedicated_athlete_id"
                    />
                    <FormInputField
                        id="new-session-location"
                        v-model="createForm.location"
                        label="Lokasi (opsional)"
                        :error="createForm.errors.location"
                    />
                    <div class="grid gap-4 md:grid-cols-3">
                        <FormInputField
                            id="new-session-date"
                            v-model="createForm.session_date"
                            label="Tanggal"
                            type="date"
                            :error="createForm.errors.session_date"
                            required
                        />
                        <FormInputField
                            id="new-session-start"
                            v-model="createForm.start_time"
                            label="Mulai"
                            type="time"
                            :error="createForm.errors.start_time"
                            required
                        />
                        <FormInputField
                            id="new-session-end"
                            v-model="createForm.end_time"
                            label="Selesai"
                            type="time"
                            :error="createForm.errors.end_time"
                            required
                        />
                    </div>
                    <FormSelectField
                        id="new-session-status"
                        v-model="createForm.status"
                        label="Status"
                        :options="[
                            { value: 'CONFIRMED', label: 'Dikonfirmasi' },
                            { value: 'NEEDS_ASSISTANT', label: 'Butuh pelatih tambahan' },
                            { value: 'DRAFT', label: 'Draft' },
                        ]"
                        :error="createForm.errors.status"
                    />
                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button type="button" variant="outline" @click="closeCreateSession">Batal</Button>
                        <Button type="submit" :disabled="createForm.processing">
                            {{ createForm.processing ? 'Menyimpan...' : 'Simpan Sesi' }}
                        </Button>
                    </div>
                </form>
            </PageSection>
        </FormModal>
    </AppLayout>
</template>
