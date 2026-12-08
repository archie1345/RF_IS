<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { BadgeCheck, ChevronRight, KeyRound, ReceiptText, ShieldCheck, UserRound } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
    account: {
        name: string;
        email: string;
        email_verified: boolean;
        account_status: string;
        roles: string[];
        certifications_count: number;
        achievements_count: number;
        two_factor_enabled: boolean;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Pengaturan', href: '/settings' }];

const roleLabels: Record<string, string> = {
    admin: 'Admin',
    coach: 'Pelatih',
    athlete: 'Atlet',
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Pengaturan" />

        <SettingsLayout>
            <div class="space-y-6">
                <section class="rounded-xl border bg-card p-5">
                    <div class="min-w-0">
                        <h1 class="text-xl font-semibold tracking-tight break-words">{{ props.account.name }}</h1>
                        <p class="mt-0.5 text-sm break-all text-muted-foreground">{{ props.account.email }}</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span class="rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium text-muted-foreground"
                                >Status: {{ props.account.account_status }}</span
                            >
                            <span
                                class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="
                                    props.account.email_verified
                                        ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                        : 'bg-amber-500/10 text-amber-700 dark:text-amber-300'
                                "
                            >
                                {{ props.account.email_verified ? 'Email terverifikasi' : 'Email belum terverifikasi' }}
                            </span>
                            <span class="rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium text-muted-foreground"
                                >Peran: {{ props.account.roles.map((r) => roleLabels[r] ?? r).join(', ') }}</span
                            >
                        </div>
                    </div>
                </section>

                <div class="grid gap-3 md:grid-cols-2">
                    <Link href="/settings/profile" class="rounded-xl border bg-card p-4 transition hover:bg-muted/40">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="flex items-center gap-2 font-semibold">
                                <UserRound class="size-4 text-muted-foreground" /> Profil dan identitas
                            </h2>
                            <ChevronRight class="size-4 text-muted-foreground" />
                        </div>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Data akun, foto 3×4, bio, sertifikasi, prestasi, dan informasi sesuai peran.
                        </p>
                        <div class="mt-3 flex flex-wrap gap-2 text-xs">
                            <span class="rounded-full bg-muted px-2.5 py-0.5 text-muted-foreground"
                                >{{ props.account.certifications_count }} sertifikasi</span
                            >
                            <span class="rounded-full bg-muted px-2.5 py-0.5 text-muted-foreground"
                                >{{ props.account.achievements_count }} prestasi</span
                            >
                        </div>
                    </Link>

                    <Link href="/settings/password" class="rounded-xl border bg-card p-4 transition hover:bg-muted/40">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="flex items-center gap-2 font-semibold">
                                <KeyRound class="size-4 text-muted-foreground" /> Kata sandi
                            </h2>
                            <ChevronRight class="size-4 text-muted-foreground" />
                        </div>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Ganti kata sandi dengan verifikasi kata sandi saat ini.
                        </p>
                    </Link>

                    <Link
                        href="/settings/two-factor"
                        class="rounded-xl border bg-card p-4 transition hover:bg-muted/40"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="flex items-center gap-2 font-semibold">
                                <ShieldCheck class="size-4 text-muted-foreground" /> Autentikasi dua faktor
                            </h2>
                            <ChevronRight class="size-4 text-muted-foreground" />
                        </div>
                        <p class="mt-1 text-sm text-muted-foreground">Tambahkan lapisan keamanan untuk login akun.</p>
                        <span
                            class="mt-3 inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium"
                            :class="
                                props.account.two_factor_enabled
                                    ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                    : 'bg-muted text-muted-foreground'
                            "
                            >{{ props.account.two_factor_enabled ? 'Aktif' : 'Belum aktif' }}</span
                        >
                    </Link>
                </div>

                <section v-if="props.account.roles.includes('admin')" class="rounded-xl border bg-card p-4 sm:p-5">
                    <div class="mb-4">
                        <h2 class="font-semibold">Pengaturan administrasi</h2>
                        <p class="mt-0.5 text-sm text-muted-foreground">
                            Tautan ini hanya tersedia untuk akun yang memiliki peran admin.
                        </p>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        <Button as-child variant="outline" class="h-auto justify-start gap-3 py-3"
                            ><Link href="/admin/billing-settings"
                                ><ReceiptText class="size-4" /> Aturan tagihan</Link
                            ></Button
                        >
                        <Button as-child variant="outline" class="h-auto justify-start gap-3 py-3"
                            ><Link href="/admin/activity-logs"
                                ><BadgeCheck class="size-4" /> Log aktivitas</Link
                            ></Button
                        >
                    </div>
                </section>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
