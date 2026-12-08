<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { QrCode } from '@lucide/vue';
import { computed, ref, toRef, watch } from 'vue';
import ActionButtonsRow from '@/components/shared/ActionButtonsRow.vue';
import DataTable from '@/components/shared/DataTable.vue';
import PageSection from '@/components/shared/PageSection.vue';
import StatCard from '@/components/shared/StatCard.vue';
import { Button } from '@/components/ui/button';
import { useAppPopup } from '@/composables/useAppPopup';
import { useRole } from '@/composables/useRole';
import AthleteQrScanner from '@/features/attendance/components/AthleteQrScanner.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { routeId } from '@/lib/routeIds';
import { dashboard } from '@/routes';
import { coachAttend, index as attendanceIndex, update as attendanceUpdate } from '@/routes/attendance';
import type { BreadcrumbItem } from '@/types';
import type { AppRole, AttendanceRow } from '@/types/domain';
import type { Metric, SelectOption, TableBadgeCell, TableColumn, TableRow } from '@/types/resource-table';
import type { AttendanceStatusValue, AttendanceUpdateResponse } from './AttendancePage.types';

const props = defineProps<{
    metrics: Metric[];
    rows: AttendanceRow[];
    coachSessions: TableRow[];
    athletes: SelectOption[];
    sessions: (SelectOption & { href?: string; date?: string; title?: string })[];
    branches: SelectOption[];
    groups: SelectOption[];
    role: AppRole;
    availableModes: AppRole[];
    activeAthleteId: string | null;
}>();
const popup = useAppPopup();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: dashboard.url() },
    { title: 'Attendance', href: attendanceIndex.url() },
];

const attendanceColumns: TableColumn[] = [
    { key: 'athlete', label: 'Atlet', mobileVisible: true },
    { key: 'session', label: 'Sesi', mobileVisible: true },
    { key: 'coach', label: 'Pelatih' },
    { key: 'checkin', label: 'Check-in', align: 'right' },
    { key: 'status', label: 'Status', mobileVisible: true },
];

const coachSessionColumns: TableColumn[] = [
    { key: 'session', label: 'Sesi', mobileVisible: true },
    { key: 'branch', label: 'Cabang' },
    { key: 'group', label: 'Kelas' },
    { key: 'schedule', label: 'Jadwal' },
    { key: 'session_status', label: 'Status sesi' },
    { key: 'attendance_status', label: 'Attendance saya' },
    { key: 'checked_at', label: 'Waktu check-in' },
];

const attendanceRows = ref<TableRow[]>(props.rows.map((row) => ({ ...row })));
const pendingAttendanceRowIds = ref<string[]>([]);
const pendingCoachSessionIds = ref<string[]>([]);

const { isAdmin, isCoach, isAthlete } = useRole(toRef(props, 'role'));
const roleTitle = computed(() => {
    if (isAdmin.value) return 'Pengelolaan attendance';
    if (isCoach.value) return 'Attendance mengajar saya';
    if (isAthlete.value) return 'Attendance atlet saya';
    return 'Attendance';
});

watch(
    () => props.rows,
    (rows) => {
        attendanceRows.value = rows.map((row) => ({ ...row }));
    },
);

function modeLabel(mode: AppRole): string {
    return ({ admin: 'Admin', coach: 'Pelatih', athlete: 'Atlet' } as Record<AppRole, string>)[mode];
}

function switchAttendanceMode(mode: AppRole): void {
    if (mode === props.role) return;

    router.get(
        attendanceIndex.url(),
        { mode },
        {
            preserveScroll: true,
            preserveState: false,
            replace: true,
        },
    );
}

function rowStatusText(row: AttendanceRow | TableRow): string {
    const status = row.status;
    return typeof status === 'object' && status !== null && 'text' in status ? status.text : String(status ?? '');
}

function canUpdateRow(row: AttendanceRow | TableRow): boolean {
    return Boolean(row.can_update);
}

function csrfHeaders(): HeadersInit {
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };
    const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
    const xsrf = document.cookie
        .split('; ')
        .find((cookie) => cookie.startsWith('XSRF-TOKEN='))
        ?.split('=')[1];
    if (csrf) headers['X-CSRF-TOKEN'] = csrf;
    if (xsrf) headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrf);
    return headers;
}

function fallbackAttendanceStatus(status: AttendanceStatusValue): TableBadgeCell {
    return (
        {
            PRESENT: { kind: 'badge', text: 'Hadir', tone: 'success' },
            ABSENT: { kind: 'badge', text: 'Tidak hadir', tone: 'danger' },
            EXCUSED: { kind: 'badge', text: 'Izin', tone: 'warning' },
            LATE: { kind: 'badge', text: 'Terlambat', tone: 'warning' },
        } as Record<AttendanceStatusValue, TableBadgeCell>
    )[status];
}

function isAttendancePending(rowId: string): boolean {
    return pendingAttendanceRowIds.value.includes(rowId);
}

function isCoachSessionPending(sessionId: string): boolean {
    return pendingCoachSessionIds.value.includes(sessionId);
}

function replaceAttendanceRow(rowId: string, row: TableRow): void {
    attendanceRows.value = attendanceRows.value.map((currentRow) =>
        String(currentRow.id) === rowId ? row : currentRow,
    );
}

function applyFallbackAttendanceStatus(rowId: string, status: AttendanceStatusValue): void {
    attendanceRows.value = attendanceRows.value.map((row) =>
        String(row.id) === rowId ? { ...row, status_value: status, status: fallbackAttendanceStatus(status) } : row,
    );
}

async function setAttendanceStatus(id: string, status: AttendanceStatusValue): Promise<void> {
    if (isAttendancePending(id)) return;

    const row = attendanceRows.value.find((candidate) => String(candidate.id) === id);
    const attendanceId = routeId(row?.route_id ?? id);
    if (!attendanceId) {
        await popup.error('Attendance gagal diperbarui', 'Baris attendance tidak valid.');
        return;
    }

    pendingAttendanceRowIds.value = [...pendingAttendanceRowIds.value, id];

    try {
        const response = await fetch(attendanceUpdate.url(String(attendanceId)), {
            method: 'PUT',
            headers: csrfHeaders(),
            credentials: 'same-origin',
            body: JSON.stringify({ status }),
        });
        const payload = (await response.json().catch(() => ({}))) as AttendanceUpdateResponse;

        if (!response.ok) throw new Error(payload.message ?? 'Attendance gagal diperbarui.');

        if (payload.row) replaceAttendanceRow(id, payload.row);
        else applyFallbackAttendanceStatus(id, status);
    } catch (error) {
        await popup.error(
            'Attendance gagal diperbarui',
            error instanceof Error ? error.message : 'Attendance gagal diperbarui.',
        );
    } finally {
        pendingAttendanceRowIds.value = pendingAttendanceRowIds.value.filter((rowId) => rowId !== id);
    }
}

function attendCoachSession(row: TableRow): void {
    const sessionId = routeId(row.session_uuid ?? row.session_id ?? row.id);
    const sessionKey = String(sessionId ?? '');
    if (!sessionId || isCoachSessionPending(sessionKey)) {
        if (!sessionId) void popup.error('Attendance pelatih gagal', 'Sesi latihan tidak valid.');
        return;
    }

    pendingCoachSessionIds.value = [...pendingCoachSessionIds.value, sessionKey];

    router.post(
        coachAttend.url(String(sessionId)),
        {},
        {
            preserveScroll: true,
            onError: (errors) => {
                void popup.error(
                    'Attendance pelatih gagal',
                    String(errors.session ?? 'Attendance pelatih gagal disimpan.'),
                );
            },
            onFinish: () => {
                pendingCoachSessionIds.value = pendingCoachSessionIds.value.filter((id) => id !== sessionKey);
            },
        },
    );
}
</script>

<template>
    <Head title="Attendance" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex min-w-0 flex-1 flex-col gap-6 p-3 sm:p-4 md:p-6">
            <PageSection
                eyebrow="Attendance workspace"
                :title="roleTitle"
                description="Pilih konteks peran yang sedang digunakan. Attendance pelatih dan atlet tetap dicatat secara terpisah."
            >
                <template v-if="props.availableModes.length > 1" #actions>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            v-for="mode in props.availableModes"
                            :key="mode"
                            type="button"
                            size="sm"
                            :variant="props.role === mode ? 'default' : 'outline'"
                            :aria-pressed="props.role === mode"
                            :data-test="`attendance-mode-${mode}`"
                            @click="switchAttendanceMode(mode)"
                        >
                            {{ modeLabel(mode) }}
                        </Button>
                    </div>
                </template>

                <div class="grid gap-4 md:grid-cols-3">
                    <StatCard v-for="metric in props.metrics" :key="metric.label" v-bind="metric" />
                </div>
            </PageSection>

            <PageSection
                v-if="isCoach"
                title="Sesi mengajar yang tersedia"
                description="Tekan Hadir hanya untuk sesi terkonfirmasi yang ditugaskan kepada Anda. Attendance atlet dikelola dari halaman sesi."
            >
                <DataTable
                    title="Attendance pelatih"
                    description="Attendance mengajar tidak digabung dengan attendance atlet meskipun akun memiliki kedua peran."
                    :columns="coachSessionColumns"
                    :rows="props.coachSessions"
                    empty-text="Tidak ada sesi mengajar yang tersedia."
                    searchable
                    search-placeholder="Cari sesi, cabang, kelas, atau tanggal..."
                    action-label="Check-in"
                >
                    <template #row-actions="{ row }">
                        <span v-if="row.has_attended" class="text-xs font-medium text-emerald-600">Sudah hadir</span>
                        <Button
                            v-else-if="row.can_attend"
                            type="button"
                            size="sm"
                            :disabled="isCoachSessionPending(String(row.session_uuid ?? row.session_id))"
                            @click="attendCoachSession(row)"
                        >
                            {{
                                isCoachSessionPending(String(row.session_uuid ?? row.session_id))
                                    ? 'Menyimpan...'
                                    : 'Hadir'
                            }}
                        </Button>
                        <span v-else class="text-xs text-muted-foreground">Belum tersedia</span>
                    </template>
                </DataTable>
            </PageSection>

            <PageSection
                v-if="isAthlete"
                title="Scan QR attendance"
                description="Attendance atlet hanya dapat dilakukan melalui QR sesi yang dibuka oleh pelatih atau admin."
            >
                <div class="grid gap-5 lg:grid-cols-[24rem_minmax(0,1fr)]">
                    <div class="min-w-0 rounded-xl border bg-card p-4">
                        <div class="mb-3 flex items-center gap-2 font-medium">
                            <QrCode class="size-5" /> Pemindai QR
                        </div>
                        <AthleteQrScanner />
                    </div>

                    <DataTable
                        title="Riwayat attendance atlet"
                        description="Riwayat ini berasal dari QR scan atau koreksi petugas."
                        :columns="attendanceColumns"
                        :rows="attendanceRows"
                        empty-text="Belum ada riwayat attendance atlet."
                        searchable
                        search-placeholder="Cari atlet, sesi, atau pelatih..."
                    />
                </div>
            </PageSection>

            <PageSection
                v-if="isAdmin"
                title="Pengelolaan attendance atlet"
                description="Admin dapat melihat dan mengoreksi seluruh attendance. Check-in normal tetap diarahkan melalui QR sesi."
            >
                <DataTable
                    title="Daftar check-in sesi"
                    description="Gunakan halaman attendance sesi untuk operasi detail dan pembukaan QR cepat."
                    :columns="attendanceColumns"
                    :rows="attendanceRows"
                    searchable
                    search-placeholder="Cari atlet, sesi, atau pelatih..."
                    action-label="Koreksi"
                >
                    <template #row-actions="{ row }">
                        <span v-if="!canUpdateRow(row)" class="text-xs text-muted-foreground">Hanya lihat</span>
                        <ActionButtonsRow v-else>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                :disabled="rowStatusText(row) === 'Present' || isAttendancePending(String(row.id))"
                                @click="setAttendanceStatus(String(row.id), 'PRESENT')"
                                >Hadir</Button
                            >
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                :disabled="rowStatusText(row) === 'Absent' || isAttendancePending(String(row.id))"
                                @click="setAttendanceStatus(String(row.id), 'ABSENT')"
                                >Tidak hadir</Button
                            >
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                :disabled="rowStatusText(row) === 'Excused' || isAttendancePending(String(row.id))"
                                @click="setAttendanceStatus(String(row.id), 'EXCUSED')"
                                >Izin</Button
                            >
                        </ActionButtonsRow>
                    </template>
                </DataTable>
            </PageSection>
        </div>
    </AppLayout>
</template>
