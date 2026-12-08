<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import { useI18n } from '@/composables/useI18n';
import { dashboard } from '@/routes';
import type { Props } from './Breadcrumbs.types';

const props = defineProps<Props>();
const { t } = useI18n();

const visibleBreadcrumbs = computed(() => {
    const current = props.breadcrumbs.at(-1);
    if (!current) return [];

    const home = props.breadcrumbs.find((item) =>
        ['beranda', 'dashboard', 'home'].includes(item.title.trim().toLowerCase()),
    );
    const homeItem = { title: 'Beranda', href: home?.href ?? dashboard.url() };

    return ['beranda', 'dashboard', 'home'].includes(current.title.trim().toLowerCase())
        ? [homeItem]
        : [homeItem, current];
});
</script>

<template>
    <Breadcrumb class="min-w-0 overflow-hidden">
        <BreadcrumbList class="min-w-0 flex-nowrap overflow-hidden">
            <template v-for="(item, index) in visibleBreadcrumbs" :key="index">
                <BreadcrumbItem
                    :class="index === visibleBreadcrumbs.length - 1 ? 'min-w-0' : 'hidden shrink-0 sm:inline-flex'"
                >
                    <template v-if="index === visibleBreadcrumbs.length - 1">
                        <BreadcrumbPage class="block max-w-[42vw] truncate sm:max-w-[55vw] lg:max-w-none">
                            {{ t(item.title) }}
                        </BreadcrumbPage>
                    </template>
                    <template v-else>
                        <BreadcrumbLink as-child>
                            <Link :href="item.href ?? '#'">{{ t(item.title) }}</Link>
                        </BreadcrumbLink>
                    </template>
                </BreadcrumbItem>
                <BreadcrumbSeparator
                    v-if="index !== visibleBreadcrumbs.length - 1"
                    class="hidden shrink-0 sm:inline-flex"
                />
            </template>
        </BreadcrumbList>
    </Breadcrumb>
</template>
