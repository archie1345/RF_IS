<script setup lang="ts">
import { SlidersHorizontal } from '@lucide/vue';
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';
import { computed, ref } from 'vue';
import DataTableFilterPanel from '@/components/shared/DataTableFilterPanel.vue';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { useI18n } from '@/composables/useI18n';
import type { TableFilter, TableFilterValue } from '@/types/resource-table';

const props = withDefaults(
    defineProps<{
        label: string;
        filters: TableFilter[];
        values: Record<string, TableFilterValue>;
        showLabel?: boolean;
        mobile?: boolean;
        open?: boolean;
    }>(),
    { showLabel: false, mobile: false, open: undefined },
);
defineOptions({ inheritAttrs: false });

const emit = defineEmits<{
    apply: [values: Record<string, TableFilterValue>];
    updateOpen: [open: boolean];
}>();
const { t } = useI18n();
const internalOpen = ref(false);
const open = computed(() => props.open ?? internalOpen.value);
const draft = ref<Record<string, TableFilterValue>>({});
const activeCount = computed(() =>
    props.filters.reduce((count, filter) => {
        const value = props.values[filter.key];
        return count + (Array.isArray(value) ? (value.length > 0 ? 1 : 0) : String(value ?? '').trim() ? 1 : 0);
    }, 0),
);
const selectedCount = computed(() =>
    props.filters.reduce((count, filter) => {
        if (filter.type !== 'select') return count;
        const value = props.values[filter.key];
        return count + (Array.isArray(value) ? value.length : String(value ?? '').trim() ? 1 : 0);
    }, 0),
);

function setOpen(next: boolean): void {
    if (next)
        draft.value = Object.fromEntries(
            props.filters.map((filter) => {
                const value = props.values[filter.key];
                return [filter.key, Array.isArray(value) ? [...value] : String(value ?? '')];
            }),
        );
    else draft.value = {};
    if (props.open === undefined) internalOpen.value = next;
    emit('updateOpen', next);
}

function apply(values: Record<string, TableFilterValue>): void {
    emit('apply', values);
    setOpen(false);
}

const triggerClass =
    'inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center gap-1 rounded-md px-2 text-sm text-muted-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
    <Dialog v-if="mobile" :open="open" @update:open="setOpen">
        <button
            type="button"
            data-test="table-filter-trigger"
            :aria-label="activeCount ? t(':column filter active', { column: label }) : t(label)"
            :title="activeCount ? t(':column filter active', { column: label }) : t(label)"
            :class="[triggerClass, $attrs.class, activeCount ? 'text-primary' : '']"
            @click="setOpen(true)"
        >
            <span class="relative"
                ><SlidersHorizontal aria-hidden="true" class="size-4" /><span
                    v-if="activeCount"
                    class="absolute -top-2 -right-2 size-2 rounded-full bg-primary"
            /></span>
            <span v-if="showLabel">{{ t(label) }}</span>
            <span v-if="showLabel && selectedCount" class="rounded-full bg-primary/10 px-1.5 text-xs text-primary">{{
                selectedCount
            }}</span>
        </button>
        <DialogContent class="sm:max-w-md">
            <DialogHeader
                ><DialogTitle>{{ t(label) }}</DialogTitle
                ><DialogDescription>{{
                    t('Choose filters, then apply to update the table.')
                }}</DialogDescription></DialogHeader
            >
            <DataTableFilterPanel
                :filters="filters"
                :values="draft"
                @update="draft = $event"
                @apply="apply"
                @cancel="setOpen(false)"
            />
        </DialogContent>
    </Dialog>
    <PopoverRoot v-else :open="open" @update:open="setOpen">
        <PopoverTrigger as-child>
            <button
                type="button"
                data-test="table-filter-trigger"
                :aria-label="t(label)"
                :title="activeCount ? t(':column filter active', { column: label }) : t(label)"
                :class="[triggerClass, $attrs.class, activeCount ? 'text-primary' : '']"
            >
                <span class="relative"
                    ><SlidersHorizontal aria-hidden="true" class="size-4" /><span
                        v-if="activeCount"
                        class="absolute -top-2 -right-2 size-2 rounded-full bg-primary"
                /></span>
                <span
                    v-if="selectedCount"
                    class="min-w-4 rounded-full bg-primary/10 px-1 text-center text-[10px] leading-4 text-primary"
                    >{{ selectedCount }}</span
                >
            </button>
        </PopoverTrigger>
        <PopoverPortal>
            <PopoverContent
                align="start"
                :side-offset="6"
                :collision-padding="12"
                class="z-50 max-h-[min(80vh,var(--reka-popover-content-available-height))] w-80 max-w-[calc(100vw-1.5rem)] overflow-y-auto rounded-xl border bg-popover p-4 text-popover-foreground shadow-lg data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0"
            >
                <h2 class="mb-3 text-sm font-semibold">{{ t(label) }}</h2>
                <DataTableFilterPanel
                    :filters="filters"
                    :values="draft"
                    popover
                    @update="draft = $event"
                    @apply="apply"
                    @cancel="setOpen(false)"
                />
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
