<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { KeyRound, LayoutDashboard, Palette, ShieldCheck, UserRound } from '@lucide/vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';

const navigation = [
    { title: 'Ringkasan', href: '/settings', icon: LayoutDashboard, exact: true },
    { title: 'Profil', href: '/settings/profile', icon: UserRound },
    { title: 'Kata sandi', href: '/settings/password', icon: KeyRound },
    { title: 'Dua faktor', href: '/settings/two-factor', icon: ShieldCheck },
    { title: 'Tampilan', href: '/settings/appearance', icon: Palette },
];

const page = usePage();
const { isCurrentUrl } = useCurrentUrl();

function active(item: (typeof navigation)[number]): boolean {
    if (item.exact) return page.url.split('?')[0] === item.href;
    return isCurrentUrl(item.href);
}
</script>

<template>
    <div v-translate class="flex flex-1 flex-col gap-6 p-3 sm:p-4 md:p-6">
        <header>
            <h1 class="text-2xl font-semibold tracking-tight">Pengaturan</h1>
            <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                Kelola identitas, keamanan, konteks peran, dan tampilan aplikasi dari satu tempat.
            </p>
        </header>

        <div class="grid min-w-0 gap-6 lg:grid-cols-[13rem_minmax(0,1fr)] lg:items-start">
            <aside class="min-w-0 lg:sticky lg:top-4">
                <nav class="flex gap-1 overflow-x-auto lg:flex-col" aria-label="Pengaturan">
                    <Link
                        v-for="item in navigation"
                        :key="item.href"
                        :href="item.href"
                        class="flex shrink-0 items-center gap-2.5 rounded-md px-3 py-2 text-sm transition"
                        :class="
                            active(item)
                                ? 'bg-muted font-medium text-foreground'
                                : 'text-muted-foreground hover:bg-muted/60 hover:text-foreground'
                        "
                    >
                        <component :is="item.icon" class="size-4 shrink-0" />
                        {{ item.title }}
                    </Link>
                </nav>
            </aside>

            <section class="min-w-0 rounded-xl border bg-card p-4 sm:p-6">
                <slot />
            </section>
        </div>
    </div>
</template>
