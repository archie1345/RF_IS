<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PageSection from '@/components/shared/PageSection.vue';
import { useI18n } from '@/composables/useI18n';
import type { Auth } from '@/types/auth';
import type { AppRole, Metric } from '@/types/resource-table';

const props = withDefaults(
    defineProps<{
        role: AppRole;
        roles?: AppRole[];
        metrics: Metric[];
    }>(),
    { roles: () => [] },
);

const page = usePage<{ auth: Auth }>();
const { t } = useI18n();
const firstName = computed(() => page.props.auth.user?.name?.trim().split(/\s+/)[0] || t('Pengguna'));
const dashboardRoles = computed<AppRole[]>(() => (props.roles.length > 0 ? props.roles : [props.role]));
const isMultiRole = computed(() => dashboardRoles.value.length > 1);

const roleLabels: Record<AppRole, string> = {
    admin: 'Admin',
    coach: 'Pelatih',
    athlete: 'Atlet',
};

const heading = computed(() => {
    if (isMultiRole.value) return t('Selamat Datang, :name', { name: firstName.value });

    const keys: Record<AppRole, string> = {
        admin: 'Selamat datang, :name',
        coach: 'Siap untuk latihan hari ini, :name?',
        athlete: 'Tetap konsisten, :name',
    };

    return t(keys[props.role], { name: firstName.value });
});

const description = computed(() => {
    if (isMultiRole.value) {
        return t('Dashboard ini menggabungkan akses :roles tanpa perlu mengganti tampilan dashboard.', {
            roles: dashboardRoles.value.map((role) => t(roleLabels[role])).join(', '),
        });
    }

    const keys: Record<AppRole, string> = {
        admin: 'Kondisi operasional klub, tindak lanjut, dan aktivitas terbaru dalam satu ringkasan.',
        coach: 'Sesi, absensi, agenda kejuaraan, dan honor yang terhubung ke akun Anda.',
        athlete: 'Latihan berikutnya, kehadiran, pembayaran, dan agenda kejuaraan Anda.',
    };

    return t(keys[props.role]);
});

const eyebrow = computed(() =>
    isMultiRole.value ? t('Dashboard gabungan') : t('Ringkasan :role', { role: t(roleLabels[props.role]) }),
);
</script>

<template>
    <PageSection :eyebrow="eyebrow" :title="heading" :description="description" />
</template>
