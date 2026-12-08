<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';
import ActionButtonsRow from '@/components/shared/ActionButtonsRow.vue';
import DataTable from '@/components/shared/DataTable.vue';
import PageSection from '@/components/shared/PageSection.vue';
import StatCard from '@/components/shared/StatCard.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { index as paymentsIndex } from '@/routes/payments';
import type { BreadcrumbItem } from '@/types';
import type { AppRole, Metric, TableColumn, TableRow } from '@/types/resource-table';

const props = withDefaults(
    defineProps<{
        role?: AppRole;
        availableModes?: AppRole[];
        metrics: Metric[];
        rows: TableRow[];
    }>(),
    {
        role: 'coach',
        availableModes: () => ['coach'],
    },
);

function modeLabel(mode: AppRole): string {
    return ({ admin: 'Admin', coach: 'Pelatih', athlete: 'Atlet' } as Record<AppRole, string>)[mode];
}

function switchPaymentMode(mode: AppRole): void {
    if (mode === props.role) return;

    router.get(
        paymentsIndex.url(),
        { mode },
        {
            preserveScroll: true,
            preserveState: false,
            replace: true,
        },
    );
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Beranda', href: dashboard.url() },
    { title: 'Payroll Saya', href: paymentsIndex.url() },
];

const columns: TableColumn[] = [
    { key: 'invoice_number', label: 'No. slip', mobileVisible: true },
    { key: 'payroll_period', label: 'Periode', mobileVisible: true },
    { key: 'payroll_basis', label: 'Dasar hitung' },
    { key: 'payroll_base', label: 'Honor dasar', align: 'right' },
    { key: 'payroll_bonus', label: 'Bonus', align: 'right' },
    { key: 'amount', label: 'Total dibayar', align: 'right', mobileVisible: true },
    { key: 'issued', label: 'Tanggal dibayar' },
    { key: 'status', label: 'Status', mobileVisible: true },
];
</script>

<template>
    <Head title="Payroll Saya" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-5 p-4 md:p-6">
            <PageSection
                eyebrow="Keuangan pelatih"
                title="Payroll saya"
                description="Lihat dasar perhitungan honor, bonus, total yang sudah dibayar, dan unduh slip sebagai bukti pembayaran."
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
                            :data-test="`payment-mode-${mode}`"
                            @click="switchPaymentMode(mode)"
                        >
                            {{ modeLabel(mode) }}
                        </Button>
                    </div>
                </template>
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                    <StatCard v-for="metric in props.metrics" :key="metric.label" v-bind="metric" />
                </div>
            </PageSection>

            <DataTable
                title="Riwayat payroll"
                description="Data ini hanya-baca. Perubahan dan penerbitan slip dilakukan oleh admin."
                :columns="columns"
                :rows="props.rows"
                empty-text="Belum ada payroll yang ditetapkan ke akun pelatih ini."
                searchable
                search-placeholder="Cari periode, nomor slip, atau status"
            >
                <template #row-actions="{ row }">
                    <ActionButtonsRow>
                        <Button v-if="row.receipt_url" as-child type="button" size="sm" variant="outline">
                            <a :href="String(row.receipt_url)" target="_blank" rel="noopener noreferrer">
                                <Download class="size-4" /> Unduh slip
                            </a>
                        </Button>
                    </ActionButtonsRow>
                </template>
            </DataTable>
        </div>
    </AppLayout>
</template>
