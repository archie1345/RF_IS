<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader } from '@/components/ui/sidebar';
import { getVisibleSections, navigationSections } from '@/lib/navigation';
import { dashboard } from '@/routes';
import type { NavSection } from '@/types';
import type { Auth } from '@/types/auth';
import type { AppRole } from '@/types/resource-table';

const page = usePage<{ auth: Auth }>();
const assignedRoles = computed<AppRole[]>(() => {
    const roles = page.props.auth.user?.roles ?? [];
    return roles.length > 0 ? roles : [page.props.auth.user?.role ?? 'athlete'];
});

const mainNavSections = computed<NavSection[]>(() => getVisibleSections(navigationSections, assignedRoles.value));
</script>

<template>
    <Sidebar>
        <SidebarHeader class="min-w-0 shrink-0 border-b border-sidebar-border/60 p-3">
            <Link
                :href="dashboard.url()"
                aria-label="Rhino Fighter Taekwondo dashboard"
                class="flex h-12 w-full min-w-0 items-center justify-center rounded-lg px-2 transition-colors group-data-[collapsible=icon]:h-10 group-data-[collapsible=icon]:w-10 group-data-[collapsible=icon]:self-center group-data-[collapsible=icon]:p-0 hover:bg-sidebar-accent"
            >
                <AppLogo />
            </Link>
        </SidebarHeader>

        <SidebarContent class="py-3"><NavMain :sections="mainNavSections" /></SidebarContent>
        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
</template>
