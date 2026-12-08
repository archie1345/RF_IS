<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import AnnouncementCard from '@/components/announcements/AnnouncementCard.vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import { index as announcementsIndex } from '@/routes/announcements';
import type { TableRow } from '@/types/resource-table';

const props = withDefaults(
    defineProps<{
        announcements?: TableRow[];
    }>(),
    {
        announcements: () => [],
    },
);

const { t } = useI18n();
</script>

<template>
    <section v-if="props.announcements.length > 0" class="rounded-xl border bg-card p-4 sm:p-5">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="text-base font-semibold">{{ t('Pengumuman') }}</h2>
            <Button as-child variant="ghost" size="sm" class="shrink-0 gap-1">
                <Link :href="announcementsIndex.url()">{{ t('Lihat semua') }} <ArrowRight class="size-3.5" /></Link>
            </Button>
        </div>

        <div class="grid gap-3 lg:grid-cols-3">
            <AnnouncementCard
                v-for="announcement in props.announcements.slice(0, 3)"
                :key="String(announcement.id)"
                :announcement="announcement"
                compact
            />
        </div>
    </section>
</template>
