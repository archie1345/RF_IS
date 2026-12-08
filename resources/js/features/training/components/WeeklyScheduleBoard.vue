<script setup lang="ts">
import { CalendarDays, Clock3, Crown, Info, MapPin, UserRound } from '@lucide/vue';
import { computed, ref } from 'vue';
import FormModal from '@/components/shared/FormModal.vue';
import LeafletLocationMap from '@/components/shared/LeafletLocationMap.vue';
import { useI18n } from '@/composables/useI18n';
import type { WeeklyScheduleCard } from '@/types/training';

const props = withDefaults(
    defineProps<{
        schedules: WeeklyScheduleCard[];
        canManage?: boolean;
        showManagementHint?: boolean;
        title?: string;
        subtitle?: string;
    }>(),
    {
        canManage: false,
        showManagementHint: false,
        title: 'Jadwal Mingguan',
        subtitle: 'Jadwal latihan',
    },
);

defineEmits<{
    edit: [schedule: WeeklyScheduleCard];
    delete: [schedule: WeeklyScheduleCard];
}>();

const { t } = useI18n();
const selectedSchedule = ref<WeeklyScheduleCard | null>(null);

const days = [
    { id: 1, name: 'Senin', english: 'Monday' },
    { id: 2, name: 'Selasa', english: 'Tuesday' },
    { id: 3, name: 'Rabu', english: 'Wednesday' },
    { id: 4, name: 'Kamis', english: 'Thursday' },
    { id: 5, name: 'Jumat', english: 'Friday' },
    { id: 6, name: 'Sabtu', english: 'Saturday' },
    { id: 7, name: 'Minggu', english: 'Sunday' },
];

const today = new Date();
const todayDay = today.getDay() === 0 ? 7 : today.getDay();

const schedulesByDay = computed(() => {
    const grouped = new Map<number, WeeklyScheduleCard[]>();
    props.schedules
        .filter((schedule) => schedule.is_active !== false)
        .forEach((schedule) => {
            grouped.set(schedule.day_of_week, [...(grouped.get(schedule.day_of_week) ?? []), schedule]);
        });
    return grouped;
});

const branchLabel = computed(() => {
    const branches = [...new Set(props.schedules.map((schedule) => schedule.branch).filter(Boolean))];
    if (branches.length === 1) return branches[0];
    if (branches.length > 1) return t('Multiple Dojang');
    return t('Rhino Fighter');
});

function typeLabel(schedule: WeeklyScheduleCard): string {
    const type = (schedule.session_type || schedule.class_type || schedule.group || 'Reguler')
        .toString()
        .replace(/_/g, ' ');
    return t(type).toUpperCase();
}

function typeTone(schedule: WeeklyScheduleCard): string {
    const value = typeLabel(schedule).toLowerCase();
    if (value.includes('prestasi') || value.includes('advanced') || value.includes('senior'))
        return 'bg-rose-500/10 text-rose-700 dark:text-rose-300';
    if (value.includes('private')) return 'bg-violet-500/10 text-violet-700 dark:text-violet-300';
    if (value.includes('dedicated')) return 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300';
    return 'bg-sky-500/10 text-sky-700 dark:text-sky-300';
}

function participantLabel(schedule: WeeklyScheduleCard): string {
    return String(schedule.child || schedule.athletes || schedule.dedicated_athlete || '').trim();
}

function openSchedule(schedule: WeeklyScheduleCard) {
    selectedSchedule.value = schedule;
}
</script>

<template>
    <section class="rounded-xl border bg-card p-4 text-foreground md:p-6">
        <div class="mb-6 grid gap-4 xl:grid-cols-[1fr_auto] xl:items-start">
            <div>
                <h2 class="text-xl font-semibold tracking-tight text-foreground">{{ t(title) }}</h2>
                <p class="mt-1 text-xs text-muted-foreground">DOJANG: {{ branchLabel }}</p>
                <p class="mt-1 text-sm text-muted-foreground">{{ t(subtitle) }}</p>
            </div>
            <div v-if="showManagementHint" class="flex justify-start gap-3 xl:justify-end">
                <div
                    class="flex min-h-10 items-center gap-2 rounded-lg border bg-background px-3 text-xs text-muted-foreground"
                >
                    <Info class="size-4 shrink-0 text-muted-foreground" />
                    {{ t('Atur jadwal di menu Master Data > Kelas') }}
                </div>
            </div>
        </div>

        <div class="grid gap-4 xl:hidden">
            <section v-for="day in days" :key="`mobile-${day.id}`" class="grid gap-2">
                <div
                    class="flex items-center justify-between gap-2 rounded-lg border px-4 py-3"
                    :class="
                        day.id === todayDay
                            ? 'border-primary/40 bg-primary/5 text-primary'
                            : 'border-border bg-card text-card-foreground'
                    "
                >
                    <div>
                        <p class="text-base leading-none font-semibold">{{ t(day.name) }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">{{ day.english }}</p>
                    </div>
                    <span
                        v-if="day.id === todayDay"
                        class="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary"
                    >
                        {{ t('Hari Ini') }}
                    </span>
                </div>

                <div
                    class="min-h-[160px] rounded-xl border p-3"
                    :class="day.id === todayDay ? 'border-primary/30 bg-primary/5' : 'border-border bg-muted/30'"
                >
                    <div
                        v-if="(schedulesByDay.get(day.id) ?? []).length"
                        class="columns-1 gap-3 space-y-3 md:columns-2 xl:columns-1"
                    >
                        <article
                            v-for="schedule in schedulesByDay.get(day.id)"
                            :key="schedule.id"
                            class="mb-3 cursor-pointer break-inside-avoid rounded-lg border bg-card p-3 text-card-foreground transition hover:bg-muted/40"
                            @click="openSchedule(schedule)"
                        >
                            <div class="mb-2.5 border-b pb-2.5">
                                <h3 class="break-words text-sm font-semibold text-card-foreground">
                                    {{
                                        schedule.session_type === 'private' && schedule.dedicated_athlete
                                            ? schedule.dedicated_athlete
                                            : schedule.title
                                    }}
                                </h3>
                                <p class="mt-0.5 break-words text-xs text-muted-foreground">
                                    {{
                                        schedule.group && schedule.group !== 'All groups'
                                            ? schedule.group
                                            : t('Sesi terbuka')
                                    }}
                                </p>
                                <span
                                    class="mt-2 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-medium"
                                    :class="typeTone(schedule)"
                                    ><Crown class="size-3" /> {{ typeLabel(schedule) }}</span
                                >
                            </div>
                            <div class="space-y-2.5 text-xs">
                                <div class="flex min-w-0 gap-2">
                                    <Clock3 class="mt-0.5 size-3.5 shrink-0 text-muted-foreground" />
                                    <div class="min-w-0">
                                        <p class="text-muted-foreground">{{ t('Waktu') }}</p>
                                        <p class="break-words text-sm text-foreground">
                                            {{ schedule.start_time || '--:--' }} - {{ schedule.end_time || '--:--' }}
                                        </p>
                                    </div>
                                </div>
                                <div class="flex min-w-0 gap-2">
                                    <MapPin class="mt-0.5 size-3.5 shrink-0 text-muted-foreground" />
                                    <div class="min-w-0">
                                        <p class="text-muted-foreground">{{ t('Lokasi') }}</p>
                                        <p class="break-words text-sm text-foreground">
                                            {{ schedule.location || schedule.branch || 'Rhino Fighter' }}
                                        </p>
                                    </div>
                                </div>
                                <div v-if="participantLabel(schedule)" class="flex min-w-0 gap-2">
                                    <UserRound class="mt-0.5 size-3.5 shrink-0 text-muted-foreground" />
                                    <div class="min-w-0">
                                        <p class="text-muted-foreground">{{ t('Atlet') }}</p>
                                        <p class="text-sm break-words text-foreground">
                                            {{ participantLabel(schedule) }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                    <div
                        v-else
                        class="flex h-full min-h-[140px] flex-col items-center justify-center rounded-lg border border-dashed text-xs text-muted-foreground"
                    >
                        <CalendarDays class="mb-2 size-6 opacity-60" />{{ t('Tidak ada latihan') }}
                    </div>
                </div>
            </section>
        </div>

        <div class="hidden gap-3 xl:grid xl:grid-cols-7">
            <div
                v-for="day in days"
                :key="`head-${day.id}`"
                class="flex items-start justify-between gap-2 rounded-lg border px-4 py-3"
                :class="
                    day.id === todayDay
                        ? 'border-primary/40 bg-primary/5 text-primary'
                        : 'border-border bg-card text-card-foreground'
                "
            >
                <div>
                    <p class="text-base leading-none font-semibold">{{ t(day.name) }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">{{ day.english }}</p>
                </div>
                <span
                    v-if="day.id === todayDay"
                    class="rounded-full bg-primary/10 px-2 py-0.5 text-[11px] font-medium text-primary"
                >
                    {{ t('Hari Ini') }}
                </span>
            </div>
        </div>

        <div class="mt-3 hidden gap-3 xl:grid xl:grid-cols-7">
            <div
                v-for="day in days"
                :key="`body-${day.id}`"
                class="min-h-[220px] rounded-xl border p-2.5"
                :class="day.id === todayDay ? 'border-primary/30 bg-primary/5' : 'border-border bg-muted/30'"
            >
                <div v-if="(schedulesByDay.get(day.id) ?? []).length" class="space-y-2.5">
                    <article
                        v-for="schedule in schedulesByDay.get(day.id)"
                        :key="schedule.id"
                        class="cursor-pointer rounded-lg border bg-card p-3 text-card-foreground transition hover:bg-muted/40"
                        @click="openSchedule(schedule)"
                    >
                        <div class="mb-2.5 border-b pb-2.5">
                            <h3 class="break-words text-sm font-semibold text-card-foreground">
                                {{
                                    schedule.session_type === 'private' && schedule.dedicated_athlete
                                        ? schedule.dedicated_athlete
                                        : schedule.title
                                }}
                            </h3>
                            <p class="mt-0.5 break-words text-xs text-muted-foreground">
                                {{
                                    schedule.group && schedule.group !== 'All groups'
                                        ? schedule.group
                                        : t('Sesi terbuka')
                                }}
                            </p>
                            <span
                                class="mt-2 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-medium"
                                :class="typeTone(schedule)"
                                ><Crown class="size-3" /> {{ typeLabel(schedule) }}</span
                            >
                        </div>
                        <div class="space-y-2.5 text-xs">
                            <div class="flex min-w-0 gap-2">
                                <Clock3 class="mt-0.5 size-3.5 shrink-0 text-muted-foreground" />
                                <div class="min-w-0">
                                    <p class="text-muted-foreground">{{ t('Waktu') }}</p>
                                    <p class="break-words text-sm text-foreground">
                                        {{ schedule.start_time || '--:--' }} - {{ schedule.end_time || '--:--' }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex min-w-0 gap-2">
                                <MapPin class="mt-0.5 size-3.5 shrink-0 text-muted-foreground" />
                                <div class="min-w-0">
                                    <p class="text-muted-foreground">{{ t('Lokasi') }}</p>
                                    <p class="break-words text-sm text-foreground">
                                        {{ schedule.location || schedule.branch || 'Rhino Fighter' }}
                                    </p>
                                </div>
                            </div>
                            <div v-if="participantLabel(schedule)" class="flex min-w-0 gap-2">
                                <UserRound class="mt-0.5 size-3.5 shrink-0 text-muted-foreground" />
                                <div class="min-w-0">
                                    <p class="text-muted-foreground">{{ t('Atlet') }}</p>
                                    <p class="text-sm break-words text-foreground">
                                        {{ participantLabel(schedule) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>
                <div
                    v-else
                    class="flex h-full min-h-[200px] flex-col items-center justify-center rounded-lg border border-dashed text-xs text-muted-foreground"
                >
                    <CalendarDays class="mb-2 size-6 opacity-60" />{{ t('Tidak ada latihan') }}
                </div>
            </div>
        </div>

        <FormModal :open="Boolean(selectedSchedule)" max-width-class="max-w-3xl" @close="selectedSchedule = null">
            <section v-if="selectedSchedule" class="grid gap-4">
                <div>
                    <p class="text-xs font-medium text-muted-foreground">{{ t('Detail Jadwal') }}</p>
                    <h2 class="mt-0.5 text-xl font-semibold">{{ selectedSchedule.title }}</h2>
                    <p class="text-sm text-muted-foreground">
                        {{ selectedSchedule.day_label }} · {{ selectedSchedule.start_time }} -
                        {{ selectedSchedule.end_time }}
                    </p>
                </div>

                <div class="grid gap-2.5 rounded-xl border bg-muted/30 p-4 text-sm">
                    <p>
                        <span class="font-semibold">{{ t('Tipe') }}:</span> {{ typeLabel(selectedSchedule) }}
                    </p>
                    <p>
                        <span class="font-semibold">{{ t('Kelas') }}:</span>
                        {{ selectedSchedule.group || t('Sesi terbuka') }}
                    </p>
                    <p v-if="participantLabel(selectedSchedule)">
                        <span class="font-semibold">{{ t('Atlet / Anak') }}:</span>
                        {{ participantLabel(selectedSchedule) }}
                    </p>
                    <p>
                        <span class="font-semibold">{{ t('Minimal sabuk') }}:</span>
                        {{ selectedSchedule.min_belt_label || '-' }}
                    </p>
                    <p>
                        <span class="font-semibold">{{ t('Coach') }}:</span> {{ selectedSchedule.coach || '-' }}
                    </p>
                    <p>
                        <span class="font-semibold">{{ t('Lokasi') }}:</span>
                        {{ selectedSchedule.location || selectedSchedule.branch || '-' }}
                    </p>
                </div>

                <LeafletLocationMap
                    v-if="selectedSchedule.latitude && selectedSchedule.longitude"
                    :latitude="selectedSchedule.latitude"
                    :longitude="selectedSchedule.longitude"
                    :marker-label="selectedSchedule.location || selectedSchedule.branch || selectedSchedule.title"
                />
                <div v-else class="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                    {{ t('Koordinat lokasi belum diisi.') }}
                </div>
            </section>
        </FormModal>
    </section>
</template>
