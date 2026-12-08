<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PageSection from '@/components/shared/PageSection.vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import { index as paymentsIndex } from '@/routes/payments';
import { index as sessionsIndex } from '@/routes/sessions';
import { index as trainingScheduleIndex } from '@/routes/training-schedule';
import type { Auth } from '@/types/auth';
import type { AppRole } from '@/types/resource-table';

const props = defineProps<{ role: AppRole }>();

const page = usePage<{ auth: Auth }>();
const { t } = useI18n();
const firstName = computed(() => page.props.auth.user?.name?.trim().split(/\s+/)[0] || t('Pengguna'));
const heading = computed(() => {
    return t('Selamat datang, :name', { name: firstName.value });
});

const description = computed(() => {
    const keys: Record<AppRole, string> = {
        admin: 'Tinjau pembayaran yang perlu diproses.',
        coach: 'Periksa sesi latihan dan absensi.',
        athlete: 'Lihat jadwal latihan berikutnya.',
    };

    return t(keys[props.role]);
});

const primaryAction = computed(() => {
    const actions = {
        admin: { label: 'Tinjau pembayaran', href: paymentsIndex.url() },
        coach: { label: 'Buka sesi latihan', href: sessionsIndex.url() },
        athlete: { label: 'Buka jadwal latihan', href: trainingScheduleIndex.url() },
    };

    return actions[props.role];
});
</script>

<template>
    <PageSection :title="heading" :description="description">
        <template #actions>
            <Button as-child>
                <Link :href="primaryAction.href">{{ t(primaryAction.label) }}</Link>
            </Button>
        </template>
    </PageSection>
</template>
