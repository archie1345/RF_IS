<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Loader2, QrCode, Smartphone, XCircle } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { show as attendanceScanShow } from '@/routes/attendance/scan';
import type { BreadcrumbItem } from '@/types';
import type { PagePropsWithAttendanceScan } from './AttendanceScanPage.types';

const props = defineProps<{
    token: string;
    state: string;
    message: string | null;
    canSubmit: boolean;
    session: {
        title: string;
        date: string;
        time: string;
        location: string | null;
        branch: string | null;
        group: string | null;
        opens_at: string | null;
        closes_at: string | null;
    } | null;
    athlete: {
        athlete_id?: string | number;
        name: string | null;
        current_status: string | null;
    } | null;
}>();

const page = usePage<PagePropsWithAttendanceScan>();
const isSubmitting = ref(false);
const submitError = ref<string | null>(null);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Beranda', href: dashboard.url() },
    { title: 'QR Attendance', href: attendanceScanShow.url(props.token) },
];

const displayedAthleteName = computed(() => props.athlete?.name ?? 'Athlete login required');
const displayedAthleteStatus = computed(() => props.athlete?.current_status ?? null);
const scanFlash = computed(() => page.props.flash?.attendanceScan ?? null);
const pageErrors = computed(() => page.props.errors ?? {});
const hasSaved = computed(
    () =>
        props.state === 'already_present' ||
        scanFlash.value?.status === 'recorded' ||
        scanFlash.value?.status === 'already_recorded',
);
const blockingError = computed(
    () =>
        submitError.value ??
        pageErrors.value.attendance ??
        pageErrors.value.athlete_id ??
        pageErrors.value.device ??
        pageErrors.value.token ??
        null,
);
const canRecordNow = computed(() => {
    if (isSubmitting.value || hasSaved.value || blockingError.value) return false;

    return props.canSubmit;
});

const stepState = computed(() => {
    if (
        blockingError.value ||
        ['invalid', 'not_open', 'closed', 'revoked', 'athlete_required', 'not_eligible'].includes(props.state)
    ) {
        return 'blocked';
    }
    if (hasSaved.value) return 'done';
    if (isSubmitting.value) return 'saving';
    if (canRecordNow.value) return 'prompt';

    return 'waiting';
});

const headline = computed(() => {
    if (stepState.value === 'done') return 'Attendance saved';
    if (stepState.value === 'saving') return 'Saving attendance...';
    if (stepState.value === 'prompt') return 'QR detected';
    if (stepState.value === 'blocked') return 'Cannot record attendance';

    return 'QR attendance';
});

const statusMessage = computed(() => {
    return (
        scanFlash.value?.message ??
        blockingError.value ??
        props.message ??
        'Hold on while we verify your QR attendance.'
    );
});

function getBrowserCoordinates(): Promise<{ latitude?: number; longitude?: number }> {
    if (typeof navigator === 'undefined' || !('geolocation' in navigator)) {
        return Promise.resolve({});
    }

    return new Promise((resolve) => {
        navigator.geolocation.getCurrentPosition(
            (position) => {
                resolve({
                    latitude: Number(position.coords.latitude.toFixed(7)),
                    longitude: Number(position.coords.longitude.toFixed(7)),
                });
            },
            () => resolve({}),
            { enableHighAccuracy: true, timeout: 4000, maximumAge: 30000 },
        );
    });
}

async function recordAttendance() {
    if (!canRecordNow.value) {
        submitError.value = statusMessage.value ?? 'Attendance cannot be saved from this QR yet.';
        return;
    }

    isSubmitting.value = true;
    submitError.value = null;

    const coords = await getBrowserCoordinates();

    router.post(attendanceScanShow.url(props.token), coords, {
        preserveScroll: true,
        onError: (errors) => {
            submitError.value = Object.values(errors)[0] ?? 'Unable to save attendance from this QR.';
        },
        onFinish: () => {
            isSubmitting.value = false;
        },
    });
}
</script>

<template>
    <Head title="QR Attendance" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex min-h-[72vh] w-full max-w-md flex-col justify-center gap-4 p-4">
            <section class="overflow-hidden rounded-[2rem] border bg-card shadow-sm">
                <div
                    class="bg-gradient-to-br from-red-50 via-background to-blue-50 p-5 dark:from-red-950/30 dark:via-background dark:to-blue-950/30"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-black tracking-[0.24em] text-brand-coral uppercase">RF Attendance</p>
                            <h1 class="mt-2 text-3xl font-black tracking-tight">{{ headline }}</h1>
                        </div>
                        <div class="rounded-3xl bg-background/80 p-4 shadow-sm ring-1 ring-border">
                            <QrCode v-if="stepState === 'prompt'" class="size-8 text-brand-blue" />
                            <Loader2 v-else-if="stepState === 'saving'" class="size-8 animate-spin text-brand-blue" />
                            <CheckCircle2
                                v-else-if="stepState === 'done'"
                                class="size-8 text-emerald-600 dark:text-emerald-400"
                            />
                            <XCircle v-else-if="stepState === 'blocked'" class="size-8 text-brand-coral" />
                            <Smartphone v-else class="size-8 text-muted-foreground" />
                        </div>
                    </div>

                    <p class="mt-3 text-sm text-muted-foreground">{{ statusMessage }}</p>
                    <p
                        v-if="scanFlash?.location_warning"
                        class="mt-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300"
                    >
                        {{
                            scanFlash.distance_meters !== null && scanFlash.distance_meters !== undefined
                                ? `Lokasi terdeteksi ${scanFlash.distance_meters} m dari radius lokasi latihan (ditandai untuk review pelatih).`
                                : 'Lokasi GPS tidak tersedia saat scan (ditandai untuk review pelatih).'
                        }}
                    </p>
                </div>

                <div class="grid gap-3 p-5">
                    <div class="grid grid-cols-3 gap-2 text-center text-xs font-semibold">
                        <div
                            class="rounded-2xl border p-3 transition"
                            :class="[
                                stepState !== 'blocked'
                                    ? 'border-brand-blue/40 bg-brand-blue/10 text-brand-blue'
                                    : 'bg-muted text-muted-foreground',
                                stepState === 'prompt' ? 'ring-2 ring-brand-blue/20' : '',
                            ]"
                        >
                            1. Scan
                        </div>
                        <div
                            class="rounded-2xl border p-3 transition"
                            :class="[
                                stepState === 'saving' || stepState === 'done'
                                    ? 'border-brand-blue/40 bg-brand-blue/10 text-brand-blue'
                                    : 'bg-muted text-muted-foreground',
                                stepState === 'saving' ? 'ring-2 ring-brand-blue/20' : '',
                            ]"
                        >
                            2. Save
                        </div>
                        <div
                            class="rounded-2xl border p-3 transition"
                            :class="
                                stepState === 'done'
                                    ? 'border-emerald-300 bg-emerald-50 text-emerald-800 ring-2 ring-emerald-500/20 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200'
                                    : 'bg-muted text-muted-foreground'
                            "
                        >
                            3. Done
                        </div>
                    </div>

                    <Button
                        v-if="canRecordNow"
                        type="button"
                        class="rounded-2xl"
                        :disabled="isSubmitting"
                        @click="recordAttendance"
                    >
                        <Loader2 v-if="isSubmitting" class="mr-2 size-4 animate-spin" />
                        {{ isSubmitting ? 'Saving attendance...' : 'Save attendance now' }}
                    </Button>

                    <section
                        v-if="props.session"
                        class="rounded-3xl border border-l-4 border-border/80 border-l-primary bg-background p-4"
                    >
                        <p class="text-xs font-bold tracking-wide text-muted-foreground uppercase">Training session</p>
                        <h2 class="mt-1 text-xl font-black">{{ props.session.title }}</h2>
                        <div class="mt-4 grid gap-2 text-sm">
                            <p><span class="text-muted-foreground">Date:</span> {{ props.session.date }}</p>
                            <p><span class="text-muted-foreground">Time:</span> {{ props.session.time }}</p>
                            <p>
                                <span class="text-muted-foreground">Location:</span>
                                {{ props.session.location ?? props.session.branch ?? '-' }}
                            </p>
                            <p><span class="text-muted-foreground">Group:</span> {{ props.session.group ?? '-' }}</p>
                        </div>
                    </section>

                    <section class="rounded-3xl border bg-background p-4">
                        <p class="text-xs font-bold tracking-wide text-muted-foreground uppercase">Athlete</p>
                        <p class="mt-1 text-lg font-black">{{ displayedAthleteName }}</p>
                        <p v-if="displayedAthleteStatus" class="mt-1 text-sm text-muted-foreground">
                            Current status: {{ displayedAthleteStatus }}
                        </p>
                    </section>

                    <a
                        :href="dashboard.url()"
                        class="rounded-2xl border px-4 py-3 text-center text-sm font-bold hover:bg-muted"
                    >
                        {{ hasSaved ? 'Done / Back to dashboard' : 'Back to dashboard' }}
                    </a>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
