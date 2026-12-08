<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Award, CircleAlert, Clock3, MapPin, WalletCards } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import { index as achievementsIndex } from '@/routes/achievements';
import { index as activityLogsIndex } from '@/routes/admin/activity-logs';
import { index as attendanceIndex } from '@/routes/attendance';
import { index as championshipsIndex } from '@/routes/championships';
import { index as paymentsIndex } from '@/routes/payments';
import { index as sessionsIndex } from '@/routes/sessions';
import { index as trainingScheduleIndex } from '@/routes/training-schedule';
import type { AppRole, TableBadgeCell, TableRow } from '@/types/resource-table';
import type { DashboardAttendanceRow, DashboardTrainingDay, BeltRow } from './DashboardOverviewSections.types';

const props = withDefaults(
    defineProps<{
        role: AppRole;
        announcements?: TableRow[];
        upcomingEvents?: TableRow[];
        profileSummary?: Record<string, string>;
        medalRows?: TableRow[];
        activityPreviewRows?: TableRow[];
        attendanceRows?: DashboardAttendanceRow[];
        trainingDays?: DashboardTrainingDay[];
        paymentRows?: TableRow[];
    }>(),
    {
        announcements: () => [],
        upcomingEvents: () => [],
        profileSummary: () => ({}),
        medalRows: () => [],
        activityPreviewRows: () => [],
        attendanceRows: () => [],
        trainingDays: () => [],
        paymentRows: () => [],
    },
);

const { locale, t } = useI18n();

const currentDate = new Date();
const today = [
    currentDate.getFullYear(),
    String(currentDate.getMonth() + 1).padStart(2, '0'),
    String(currentDate.getDate()).padStart(2, '0'),
].join('-');

function cellText(value: unknown): string {
    if (value && typeof value === 'object' && 'text' in value) {
        return String((value as TableBadgeCell).text);
    }

    return String(value ?? '');
}

function formatDate(value: string | undefined): string {
    if (!value) return '-';
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return value;

    return new Intl.DateTimeFormat(locale.value === 'en' ? 'en-US' : 'id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(`${value}T00:00:00`));
}

function attendanceStatus(row: DashboardAttendanceRow): string {
    return String(row.status_value || cellText(row.status) || 'UNKNOWN').toUpperCase();
}

function attendanceLabel(row: DashboardAttendanceRow): string {
    const status = attendanceStatus(row);
    const labels: Record<string, string> = {
        PRESENT: 'Hadir',
        HADIR: 'Hadir',
        EXCUSED: 'Izin',
        IZIN: 'Izin',
        SICK: 'Sakit',
        SAKIT: 'Sakit',
        ABSENT: 'Tidak hadir',
        ALPHA: 'Alpha',
        LATE: 'Terlambat',
        TERLAMBAT: 'Terlambat',
    };

    return t(labels[status] ?? status);
}

function attendanceClass(row: DashboardAttendanceRow): string {
    const status = attendanceStatus(row);

    if (status === 'PRESENT') return 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300';
    if (status === 'EXCUSED' || status === 'LATE') return 'bg-amber-500/10 text-amber-700 dark:text-amber-300';

    return 'bg-rose-500/10 text-rose-700 dark:text-rose-300';
}

function remainingAmount(row: TableRow): number {
    const digits = String(row.remaining ?? '').replace(/[^0-9]/g, '');

    if (digits !== '') return Number(digits);

    const status = cellText(row.status).toLowerCase();
    return ['unpaid', 'partial', 'pending', 'waiting'].some((label) => status.includes(label)) ? 1 : 0;
}

const upcomingTraining = computed(() =>
    [...props.trainingDays]
        .filter((session) => session.date >= today)
        .sort((left, right) => `${left.date} ${left.time}`.localeCompare(`${right.date} ${right.time}`))
        .slice(0, 6),
);

const nextTraining = computed(() => upcomingTraining.value[0] ?? null);
const recentAttendance = computed(() => props.attendanceRows.slice(0, 6));
const attentionPayments = computed(() => props.paymentRows.filter((row) => remainingAmount(row) > 0));
const nextEvents = computed(() => props.upcomingEvents.slice(0, 4));
const latestActivity = computed(() => props.activityPreviewRows.slice(0, 6));

const attendanceSummary = computed(() => {
    const summary = { present: 0, absent: 0, excused: 0 };

    props.attendanceRows.forEach((row) => {
        const status = attendanceStatus(row);
        if (status === 'PRESENT') summary.present += 1;
        else if (status === 'EXCUSED' || status === 'LATE') summary.excused += 1;
        else summary.absent += 1;
    });

    return summary;
});

const beltRows = computed<BeltRow[]>(() => {
    const labels: Record<string, string> = {
        GEUP_1: 'Geup 1',
        GEUP_2: 'Geup 2',
        GEUP_3: 'Geup 3',
        GEUP_4: 'Geup 4',
        GEUP_5: 'Geup 5',
        GEUP_6: 'Geup 6',
        GEUP_7: 'Geup 7',
        GEUP_8: 'Geup 8',
        GEUP_9: 'Geup 9',
        GEUP_10: 'Geup 10',
        DAN: 'Dan',
    };

    return props.medalRows
        .map((row) => {
            const rawLabel = String(row.type ?? row.label ?? t('Belum diisi'));
            return { label: labels[rawLabel] ?? rawLabel, count: Number(row.count ?? 0), color: '' };
        })
        .filter((row) => row.count > 0)
        .sort((left, right) => right.count - left.count);
});

const largestBeltCount = computed(() => Math.max(...beltRows.value.map((row) => row.count), 1));

const profileRows = computed(() => {
    const labels: Record<string, string> = {
        geup: t('Tingkat sabuk'),
        height: t('Tinggi badan'),
        weight: t('Berat badan'),
        certifications: t('Sertifikasi'),
    };

    return Object.entries(props.profileSummary).map(([key, value]) => ({
        key,
        label: labels[key] ?? key,
        value,
    }));
});
</script>

<template>
    <div class="space-y-5">
        <template v-if="props.role === 'admin'">
            <div class="grid gap-5 xl:grid-cols-[1.45fr_0.85fr]">
                <section class="rounded-xl border bg-card p-5">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold">{{ t('Sesi latihan terdekat') }}</h2>
                        <Button as-child variant="ghost" size="sm" class="gap-1.5">
                            <Link :href="sessionsIndex.url()">{{ t('Semua sesi') }} <ArrowRight class="size-4" /></Link>
                        </Button>
                    </div>

                    <div v-if="upcomingTraining.length" class="divide-y">
                        <div
                            v-for="session in upcomingTraining"
                            :key="session.id"
                            class="flex flex-wrap items-start justify-between gap-2 py-3 first:pt-0 last:pb-0"
                        >
                            <div class="min-w-0">
                                <p class="font-medium">{{ session.title }}</p>
                                <p class="mt-0.5 flex flex-wrap gap-x-3 gap-y-1 text-xs text-muted-foreground">
                                    <span>{{ session.group }}</span>
                                    <span class="inline-flex items-center gap-1"
                                        ><Clock3 class="size-3.5" />{{ session.time }}</span
                                    >
                                    <span class="inline-flex items-center gap-1"
                                        ><MapPin class="size-3.5" />{{ session.branch }}</span
                                    >
                                </p>
                            </div>
                            <p class="text-sm text-muted-foreground">{{ formatDate(session.date) }}</p>
                        </div>
                    </div>
                    <p v-else class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                        {{ t('Belum ada sesi latihan mendatang.') }}
                    </p>
                </section>

                <section class="rounded-xl border bg-card p-5">
                    <h2 class="mb-4 text-base font-semibold">{{ t('Prioritas hari ini') }}</h2>
                    <div class="space-y-2">
                        <Link
                            :href="paymentsIndex.url()"
                            class="flex items-start gap-3 rounded-lg border p-3 transition hover:bg-muted/40"
                        >
                            <WalletCards class="mt-0.5 size-4 shrink-0 text-amber-600" />
                            <div class="min-w-0 flex-1">
                                <p class="font-medium">
                                    {{ t(':count pembayaran terbuka', { count: attentionPayments.length }) }}
                                </p>
                                <p class="text-sm text-muted-foreground">
                                    {{ t('Belum lunas atau masih menunggu penyelesaian.') }}
                                </p>
                            </div>
                        </Link>
                        <Link
                            :href="attendanceIndex.url()"
                            class="flex items-start gap-3 rounded-lg border p-3 transition hover:bg-muted/40"
                        >
                            <CircleAlert class="mt-0.5 size-4 shrink-0 text-rose-600" />
                            <div class="min-w-0 flex-1">
                                <p class="font-medium">
                                    {{ t(':count catatan tidak hadir', { count: attendanceSummary.absent }) }}
                                </p>
                                <p class="text-sm text-muted-foreground">
                                    {{ t('Berdasarkan data absensi terbaru yang tampil.') }}
                                </p>
                            </div>
                        </Link>
                    </div>
                </section>
            </div>

            <section class="rounded-xl border bg-card p-5">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="text-base font-semibold">{{ t('Kejuaraan & UKT') }}</h2>
                    <Button as-child variant="ghost" size="sm"
                        ><Link :href="championshipsIndex.url()">{{ t('Semua') }}</Link></Button
                    >
                </div>
                <div v-if="nextEvents.length" class="divide-y">
                    <div v-for="row in nextEvents" :key="String(row.id)" class="py-3 first:pt-0 last:pb-0">
                        <p class="font-medium">{{ row.event }}</p>
                        <p class="mt-0.5 text-sm text-muted-foreground">{{ row.date }} · {{ row.location }}</p>
                    </div>
                </div>
                <p v-else class="text-sm text-muted-foreground">{{ t('Belum ada event mendatang.') }}</p>
            </section>

            <div class="grid gap-5 xl:grid-cols-2">
                <section class="rounded-xl border bg-card p-5">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold">{{ t('Aktivitas terbaru') }}</h2>
                        <Button as-child variant="ghost" size="sm"
                            ><Link :href="activityLogsIndex.url()">{{ t('Lihat log') }}</Link></Button
                        >
                    </div>
                    <div v-if="latestActivity.length" class="divide-y">
                        <div v-for="row in latestActivity" :key="String(row.id)" class="py-2.5 first:pt-0 last:pb-0">
                            <p class="text-sm">{{ row.description || row.action }}</p>
                            <p class="mt-0.5 text-xs text-muted-foreground">{{ row.actor }} · {{ row.time }}</p>
                        </div>
                    </div>
                    <p v-else class="text-sm text-muted-foreground">{{ t('Belum ada aktivitas terbaru.') }}</p>
                </section>

                <section class="rounded-xl border bg-card p-5">
                    <h2 class="mb-4 text-base font-semibold">{{ t('Distribusi tingkat sabuk') }}</h2>
                    <div v-if="beltRows.length" class="space-y-3">
                        <div v-for="row in beltRows" :key="row.label">
                            <div class="mb-1 flex items-center justify-between text-sm">
                                <span class="text-muted-foreground">{{ row.label }}</span>
                                <span class="font-medium">{{ row.count }}</span>
                            </div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-muted">
                                <div
                                    class="h-full rounded-full bg-primary"
                                    :style="{ width: `${(row.count / largestBeltCount) * 100}%` }"
                                ></div>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-sm text-muted-foreground">{{ t('Data sabuk atlet belum tersedia.') }}</p>
                </section>
            </div>
        </template>

        <template v-else-if="props.role === 'coach'">
            <div class="grid gap-5 xl:grid-cols-[1.4fr_0.8fr]">
                <section class="rounded-xl border bg-card p-5">
                    <h2 class="text-base font-semibold">{{ t('Fokus berikutnya') }}</h2>
                    <div v-if="nextTraining" class="mt-4">
                        <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                            <div>
                                <p class="text-xl font-semibold">{{ nextTraining.title }}</p>
                                <p class="mt-0.5 text-sm text-muted-foreground">{{ nextTraining.group }}</p>
                                <p class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
                                    <span>{{ formatDate(nextTraining.date) }}</span>
                                    <span>{{ nextTraining.time }}</span>
                                    <span>{{ nextTraining.branch }}</span>
                                </p>
                            </div>
                            <Button as-child
                                ><Link :href="sessionsIndex.url()">{{ t('Buka sesi') }}</Link></Button
                            >
                        </div>
                    </div>
                    <p
                        v-else
                        class="mt-4 rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
                    >
                        {{ t('Tidak ada sesi yang ditugaskan dalam waktu dekat.') }}
                    </p>
                </section>

                <section class="rounded-xl border bg-card p-5">
                    <h2 class="text-base font-semibold">{{ t('Ringkasan terbaru') }}</h2>
                    <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-lg bg-muted/50 p-3">
                            <p class="text-2xl font-semibold text-emerald-600">{{ attendanceSummary.present }}</p>
                            <p class="text-xs text-muted-foreground">{{ t('Hadir') }}</p>
                        </div>
                        <div class="rounded-lg bg-muted/50 p-3">
                            <p class="text-2xl font-semibold text-amber-600">{{ attendanceSummary.excused }}</p>
                            <p class="text-xs text-muted-foreground">{{ t('Izin/Terlambat') }}</p>
                        </div>
                        <div class="rounded-lg bg-muted/50 p-3">
                            <p class="text-2xl font-semibold text-rose-600">{{ attendanceSummary.absent }}</p>
                            <p class="text-xs text-muted-foreground">{{ t('Tidak hadir') }}</p>
                        </div>
                    </div>
                    <Button as-child variant="outline" class="mt-4 w-full"
                        ><Link :href="attendanceIndex.url()">{{ t('Kelola absensi') }}</Link></Button
                    >
                </section>
            </div>

            <div class="grid gap-5 xl:grid-cols-2">
                <section class="rounded-xl border bg-card p-5">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold">{{ t('Jadwal saya') }}</h2>
                        <Button as-child variant="ghost" size="sm"
                            ><Link :href="trainingScheduleIndex.url()">{{ t('Lihat jadwal') }}</Link></Button
                        >
                    </div>
                    <div v-if="upcomingTraining.length" class="divide-y">
                        <div
                            v-for="session in upcomingTraining.slice(0, 4)"
                            :key="session.id"
                            class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0"
                        >
                            <div class="min-w-0">
                                <p class="font-medium">{{ session.title }}</p>
                                <p class="text-sm text-muted-foreground">
                                    {{ session.group }} · {{ session.branch }} · {{ session.time }}
                                </p>
                            </div>
                            <p class="shrink-0 text-sm text-muted-foreground">{{ formatDate(session.date) }}</p>
                        </div>
                    </div>
                    <p v-else class="text-sm text-muted-foreground">{{ t('Belum ada jadwal yang ditugaskan.') }}</p>
                </section>

                <section class="rounded-xl border bg-card p-5">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold">{{ t('Catatan pembayaran') }}</h2>
                        <Button as-child variant="ghost" size="sm"
                            ><Link :href="paymentsIndex.url()">{{ t('Selengkapnya') }}</Link></Button
                        >
                    </div>
                    <div v-if="props.paymentRows.length" class="divide-y">
                        <div
                            v-for="row in props.paymentRows.slice(0, 4)"
                            :key="String(row.id)"
                            class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0"
                        >
                            <div>
                                <p class="font-medium">{{ row.total || row.athlete || t('Honor') }}</p>
                                <p class="text-sm text-muted-foreground">{{ t('Sisa') }}: {{ row.remaining || '-' }}</p>
                            </div>
                            <span class="rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium">{{
                                t(cellText(row.status))
                            }}</span>
                        </div>
                    </div>
                    <p v-else class="text-sm text-muted-foreground">
                        {{ t('Belum ada catatan honor untuk akun ini.') }}
                    </p>
                </section>
            </div>
        </template>

        <template v-else>
            <div class="grid gap-5 xl:grid-cols-[1.35fr_0.85fr]">
                <section class="rounded-xl border bg-card p-5">
                    <h2 class="text-base font-semibold">{{ t('Latihan berikutnya') }}</h2>
                    <div v-if="nextTraining" class="mt-4">
                        <p class="text-xl font-semibold">{{ nextTraining.title }}</p>
                        <p class="mt-0.5 text-sm text-muted-foreground">{{ nextTraining.group }}</p>
                        <dl class="mt-4 grid gap-3 sm:grid-cols-3">
                            <div>
                                <dt class="text-xs text-muted-foreground">{{ t('Tanggal') }}</dt>
                                <dd class="mt-0.5 font-medium">{{ formatDate(nextTraining.date) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">{{ t('Waktu') }}</dt>
                                <dd class="mt-0.5 font-medium">{{ nextTraining.time }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">{{ t('Lokasi') }}</dt>
                                <dd class="mt-0.5 font-medium">{{ nextTraining.branch }}</dd>
                            </div>
                        </dl>
                        <Button as-child class="mt-5"
                            ><Link :href="attendanceIndex.url()">{{ t('Scan QR & absensi') }}</Link></Button
                        >
                    </div>
                    <p v-else class="mt-4 text-sm text-muted-foreground">
                        {{ t('Belum ada jadwal latihan mendatang.') }}
                    </p>
                </section>

                <section class="rounded-xl border bg-card p-5">
                    <h2 class="text-base font-semibold">{{ t('Data saya') }}</h2>
                    <div v-if="profileRows.length" class="mt-4 divide-y">
                        <div
                            v-for="item in profileRows"
                            :key="item.key"
                            class="flex items-center justify-between gap-4 py-2.5 first:pt-0 last:pb-0"
                        >
                            <span class="text-sm text-muted-foreground">{{ item.label }}</span>
                            <span class="text-sm font-medium">{{ item.value }}</span>
                        </div>
                    </div>
                    <Button as-child variant="outline" class="mt-4 w-full"
                        ><Link :href="achievementsIndex.url()"
                            ><Award class="mr-2 size-4" />{{ t('Prestasi & sertifikat') }}</Link
                        ></Button
                    >
                </section>
            </div>

            <div class="grid gap-3 md:grid-cols-3">
                <Link
                    :href="attendanceIndex.url()"
                    class="flex items-center justify-between rounded-xl border bg-card p-4 transition hover:bg-muted/40"
                >
                    <div>
                        <p class="text-2xl font-semibold">{{ attendanceSummary.present }}</p>
                        <p class="text-sm text-muted-foreground">{{ t('Kehadiran tercatat') }}</p>
                    </div>
                    <ArrowRight class="size-4 text-muted-foreground" />
                </Link>
                <Link
                    :href="paymentsIndex.url()"
                    class="flex items-center justify-between rounded-xl border bg-card p-4 transition hover:bg-muted/40"
                >
                    <div>
                        <p class="text-2xl font-semibold">{{ attentionPayments.length }}</p>
                        <p class="text-sm text-muted-foreground">{{ t('Pembayaran perlu perhatian') }}</p>
                    </div>
                    <ArrowRight class="size-4 text-muted-foreground" />
                </Link>
                <Link
                    :href="championshipsIndex.url()"
                    class="flex items-center justify-between rounded-xl border bg-card p-4 transition hover:bg-muted/40"
                >
                    <div>
                        <p class="text-2xl font-semibold">{{ nextEvents.length }}</p>
                        <p class="text-sm text-muted-foreground">{{ t('Event mendatang') }}</p>
                    </div>
                    <ArrowRight class="size-4 text-muted-foreground" />
                </Link>
            </div>

            <div class="grid gap-5 xl:grid-cols-2">
                <section class="rounded-xl border bg-card p-5">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold">{{ t('Jadwal latihan saya') }}</h2>
                        <Button as-child variant="ghost" size="sm"
                            ><Link :href="trainingScheduleIndex.url()">{{ t('Semua jadwal') }}</Link></Button
                        >
                    </div>
                    <div v-if="upcomingTraining.length" class="divide-y">
                        <div
                            v-for="session in upcomingTraining.slice(0, 5)"
                            :key="session.id"
                            class="py-3 first:pt-0 last:pb-0"
                        >
                            <p class="font-medium">{{ session.title }}</p>
                            <p class="text-sm text-muted-foreground">
                                {{ formatDate(session.date) }} · {{ session.time }} · {{ session.branch }}
                            </p>
                        </div>
                    </div>
                    <p v-else class="text-sm text-muted-foreground">{{ t('Belum ada jadwal latihan.') }}</p>
                </section>
                <section class="rounded-xl border bg-card p-5">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold">{{ t('Absensi terakhir') }}</h2>
                        <Button as-child variant="ghost" size="sm"
                            ><Link :href="attendanceIndex.url()">{{ t('Riwayat lengkap') }}</Link></Button
                        >
                    </div>
                    <div v-if="recentAttendance.length" class="divide-y">
                        <div
                            v-for="row in recentAttendance"
                            :key="String(row.id)"
                            class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0"
                        >
                            <p class="text-sm">{{ formatDate(row.date || row.session_date) }}</p>
                            <span
                                class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="attendanceClass(row)"
                                >{{ attendanceLabel(row) }}</span
                            >
                        </div>
                    </div>
                    <p v-else class="text-sm text-muted-foreground">{{ t('Belum ada riwayat absensi.') }}</p>
                </section>
            </div>
        </template>
    </div>
</template>
