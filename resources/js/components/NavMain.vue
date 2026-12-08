<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useI18n } from '@/composables/useI18n';
import type { NavItem, NavSection } from '@/types';

const props = withDefaults(
    defineProps<{
        items?: NavItem[];
        sections?: NavSection[];
    }>(),
    {
        items: () => [],
        sections: () => [],
    },
);

const { currentUrl } = useCurrentUrl();
const { t } = useI18n();
const { isMobile, setOpenMobile } = useSidebar();

const visibleSections = computed<NavSection[]>(() => {
    if (props.sections.length > 0) return props.sections.filter((section) => section.items.length > 0);
    return props.items.length > 0 ? [{ label: 'Menu', items: props.items }] : [];
});

function hrefText(href: unknown): string {
    return typeof href === 'string' ? href : String(href ?? '');
}

function itemPathname(href: unknown): string {
    const raw = hrefText(href);
    if (!raw) return '';
    try {
        return raw.startsWith('http') ? new URL(raw).pathname : raw.split('?')[0];
    } catch {
        return raw;
    }
}

const activeItemPath = computed<string>(() => {
    const currentPath = currentUrl.value;
    const candidates = visibleSections.value
        .flatMap((section) => section.items)
        .map((item) => itemPathname(item.href))
        .filter((path) => {
            if (!path) return false;
            if (path === currentPath) return true;
            if (path === '/admin') return currentPath.startsWith('/admin/accounts/');
            return path !== '/' && currentPath.startsWith(`${path}/`);
        })
        .sort((left, right) => right.length - left.length);

    return candidates[0] ?? '';
});

function isItemActive(href: unknown): boolean {
    const path = itemPathname(href);
    return path !== '' && path === activeItemPath.value;
}

function closeMobileMenu(): void {
    if (isMobile.value) setOpenMobile(false);
}
</script>

<template>
    <SidebarGroup v-for="section in visibleSections" :key="section.label" class="px-2 py-1.5">
        <SidebarGroupLabel class="text-xs font-medium tracking-normal text-muted-foreground">{{
            t(section.label)
        }}</SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem
                v-for="item in section.items"
                :key="`${section.label}-${item.title}-${hrefText(item.href)}`"
            >
                <SidebarMenuButton
                    v-if="item.href"
                    as-child
                    :is-active="isItemActive(item.href)"
                    :tooltip="t(item.title)"
                >
                    <Link :href="item.href" @click="closeMobileMenu">
                        <component :is="item.icon" v-if="item.icon" />
                        <span>{{ t(item.title) }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
