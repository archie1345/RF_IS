<script setup lang="ts">
import { Search } from '@lucide/vue';
import { SliderRange, SliderRoot, SliderThumb, SliderTrack } from 'reka-ui';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import type { TableFilter, TableFilterValue } from '@/types/resource-table';

const props = defineProps<{ filters: TableFilter[]; values: Record<string, TableFilterValue>; popover?: boolean }>();
const emit = defineEmits<{
    update: [values: Record<string, TableFilterValue>];
    apply: [values: Record<string, TableFilterValue>];
    cancel: [];
}>();
const { t } = useI18n();
const optionSearch = ref<Record<string, string>>({});

function update(key: string, value: TableFilterValue): void {
    emit('update', { ...props.values, [key]: value });
}

function optionsFor(filter: TableFilter) {
    return filter.optionGroups?.length ? filter.optionGroups.flatMap((group) => group.options) : (filter.options ?? []);
}

function filteredOptions(filter: TableFilter) {
    const query = (optionSearch.value[filter.key] ?? '').trim().toLowerCase();
    return optionsFor(filter).filter((option) => !query || t(option.label).toLowerCase().includes(query));
}

function rangeValue(filter: TableFilter): number[] {
    const value = props.values[filter.key];
    const min = filter.min ?? 0;
    const max = filter.max ?? 100;
    return Array.isArray(value) && value.length === 2 ? value.map(Number) : [min, max];
}

function setRange(filter: TableFilter, values: number[]): void {
    update(filter.key, values[0] === (filter.min ?? 0) && values[1] === (filter.max ?? 100) ? [] : values.map(String));
}

function setBound(filter: TableFilter, index: number, event: Event): void {
    const input = event.target as HTMLInputElement;
    const bounds = rangeValue(filter);
    const min = filter.min ?? 0;
    const max = filter.max ?? 100;
    const value = input.valueAsNumber;
    if (Number.isFinite(value)) {
        const step = filter.step ?? 1;
        const clamped = Math.max(min, Math.min(max, value));
        bounds[index] = min + Math.round((clamped - min) / step) * step;
        if (index === 0) bounds[0] = Math.min(bounds[0], bounds[1]);
        else bounds[1] = Math.max(bounds[1], bounds[0]);
        setRange(filter, bounds);
    }
    input.value = String(bounds[index]);
}

function toggleAll(filter: TableFilter): void {
    const all = optionsFor(filter).map((option) => String(option.value));
    const selected = Array.isArray(props.values[filter.key]) ? (props.values[filter.key] as string[]) : [];
    update(filter.key, selected.length === all.length ? [] : all);
}

function isChecked(filter: TableFilter, option: string | number): boolean {
    const value = props.values[filter.key];
    return filter.multiple === false
        ? String(value ?? '') === String(option)
        : Array.isArray(value) && value.map(String).includes(String(option));
}

function toggleOption(filter: TableFilter, option: string | number, checked: boolean): void {
    const value = String(option);
    if (filter.multiple === false) {
        update(filter.key, checked ? value : '');
        return;
    }
    const selected = Array.isArray(props.values[filter.key]) ? (props.values[filter.key] as string[]) : [];
    update(filter.key, checked ? [...selected, value] : selected.filter((item) => item !== value));
}

function clear(): void {
    const next = { ...props.values };
    props.filters.forEach((filter) => {
        next[filter.key] = filter.type === 'text' || !filter.type ? '' : [];
    });
    emit('update', next);
}

function apply(): void {
    const next = { ...props.values };
    props.filters.forEach((filter) => {
        const value = next[filter.key];
        if (typeof value === 'string') next[filter.key] = value.trim();
        if (filter.type === 'select' && Array.isArray(value) && value.length === optionsFor(filter).length) {
            next[filter.key] = [];
        }
        if (filter.type === 'date' && Array.isArray(value) && !value.some((bound) => String(bound).trim())) {
            next[filter.key] = [];
        }
    });
    emit('apply', next);
}

function dateValue(key: string): string[] {
    const value = props.values[key];
    return Array.isArray(value) ? [String(value[0] ?? ''), String(value[1] ?? '')] : ['', ''];
}

function setDateBound(filter: TableFilter, index: number, value: string): void {
    const bounds = dateValue(filter.key);
    bounds[index] = value;
    if (bounds[0] && bounds[1] && bounds[0] > bounds[1]) bounds[index === 0 ? 1 : 0] = value;
    update(filter.key, bounds.some(Boolean) ? bounds : []);
}
</script>

<template>
    <form class="grid gap-4" @submit.prevent="apply">
        <div class="flex items-center justify-between gap-2">
            <span class="text-sm font-semibold">{{ t('Filter options') }}</span>
            <Button variant="ghost" type="button" size="sm" class="text-primary" @click="clear">{{
                t('Clear')
            }}</Button>
        </div>
        <div
            class="grid gap-4 overflow-y-auto pr-1"
            :style="{
                maxHeight: props.popover
                    ? 'min(55vh, calc(var(--reka-popover-content-available-height) - 12rem))'
                    : 'min(55vh, 32rem)',
            }"
        >
            <section
                v-for="filter in filters"
                :key="filter.key"
                class="grid gap-2 border-b pb-3 last:border-0 last:pb-0"
            >
                <h3 class="text-sm font-medium">{{ t(filter.label) }}</h3>
                <template v-if="filter.type === 'select'">
                    <div class="relative">
                        <Search class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <input
                            v-model="optionSearch[filter.key]"
                            type="search"
                            :placeholder="t(filter.searchPlaceholder ?? 'Search options')"
                            class="h-10 w-full rounded-md border bg-background pr-3 pl-9 text-sm"
                        />
                    </div>
                    <div class="flex justify-end">
                        <button
                            type="button"
                            class="text-xs font-medium text-primary hover:underline"
                            @click="toggleAll(filter)"
                        >
                            {{ t('Select all / clear all') }}
                        </button>
                    </div>
                    <div class="max-h-56 overflow-y-auto">
                        <template v-if="filter.optionGroups?.length">
                            <fieldset v-for="group in filter.optionGroups" :key="group.label" class="mb-2 last:mb-0">
                                <legend class="py-1 text-xs font-semibold text-muted-foreground">
                                    {{ t(group.label) }}
                                </legend>
                                <label
                                    v-for="option in group.options.filter((item) =>
                                        filteredOptions(filter).some((visible) => visible.value === item.value),
                                    )"
                                    :key="option.value"
                                    class="flex min-h-10 items-center gap-2 text-sm"
                                >
                                    <input
                                        :type="filter.multiple === false ? 'radio' : 'checkbox'"
                                        :name="`filter-${filter.key}`"
                                        :checked="isChecked(filter, option.value)"
                                        class="size-4 accent-primary"
                                        @change="
                                            toggleOption(
                                                filter,
                                                option.value,
                                                ($event.target as HTMLInputElement).checked,
                                            )
                                        "
                                    />
                                    {{ t(option.label) }}
                                </label>
                            </fieldset>
                        </template>
                        <label
                            v-else
                            v-for="option in filteredOptions(filter)"
                            :key="option.value"
                            class="flex min-h-10 items-center gap-2 text-sm"
                        >
                            <input
                                :type="filter.multiple === false ? 'radio' : 'checkbox'"
                                :name="`filter-${filter.key}`"
                                :checked="isChecked(filter, option.value)"
                                class="size-4 accent-primary"
                                @change="
                                    toggleOption(filter, option.value, ($event.target as HTMLInputElement).checked)
                                "
                            />
                            {{ t(option.label) }}
                        </label>
                        <p v-if="!filteredOptions(filter).length" class="py-2 text-sm text-muted-foreground">
                            {{ t('No options found') }}
                        </p>
                    </div>
                </template>
                <template v-else-if="filter.type === 'range'">
                    <SliderRoot
                        class="relative flex h-10 touch-none items-center"
                        :model-value="rangeValue(filter)"
                        :min="filter.min ?? 0"
                        :max="filter.max ?? 100"
                        :step="filter.step ?? 1"
                        @update:model-value="(next) => next && setRange(filter, next)"
                    >
                        <SliderTrack class="relative h-1 grow rounded-full bg-muted"
                            ><SliderRange class="absolute h-full rounded-full bg-primary"
                        /></SliderTrack>
                        <SliderThumb
                            v-for="index in 2"
                            :key="index"
                            :aria-label="t(index === 1 ? 'Minimum' : 'Maximum')"
                            class="block size-5 rounded-full border-2 border-primary bg-popover focus-visible:ring-2 focus-visible:ring-ring"
                        />
                    </SliderRoot>
                    <div class="grid grid-cols-2 gap-2">
                        <label v-for="(bound, index) in ['Minimum', 'Maximum']" :key="bound" class="grid gap-1 text-xs"
                            >{{ t(bound) }}
                            <div class="relative">
                                <input
                                    type="number"
                                    :min="filter.min ?? 0"
                                    :max="filter.max ?? 100"
                                    :step="filter.step ?? 1"
                                    :value="rangeValue(filter)[index]"
                                    :class="[
                                        'h-10 w-full min-w-0 rounded-md border bg-background px-2 text-sm',
                                        filter.format === 'currency'
                                            ? 'pr-9'
                                            : filter.format === 'percent'
                                              ? 'pr-7'
                                              : '',
                                    ]"
                                    @change="setBound(filter, index, $event)"
                                    @keydown.enter.prevent="setBound(filter, index, $event)"
                                />
                                <span
                                    v-if="filter.format === 'percent'"
                                    class="pointer-events-none absolute top-1/2 right-2 -translate-y-1/2 text-xs text-muted-foreground"
                                    >%</span
                                >
                                <span
                                    v-else-if="filter.format === 'currency'"
                                    class="pointer-events-none absolute top-1/2 right-2 -translate-y-1/2 text-xs text-muted-foreground"
                                    >{{ filter.currency ?? '¤' }}</span
                                >
                            </div>
                        </label>
                    </div>
                </template>
                <template v-else-if="filter.type === 'date'">
                    <div class="grid grid-cols-2 gap-2">
                        <label
                            v-for="(bound, index) in ['Start date', 'End date']"
                            :key="bound"
                            class="grid gap-1 text-xs"
                            >{{ t(bound) }}
                            <input
                                type="date"
                                :value="dateValue(filter.key)[index]"
                                class="h-10 min-w-0 rounded-md border bg-background px-2 text-sm"
                                @input="setDateBound(filter, index, ($event.target as HTMLInputElement).value)"
                            />
                        </label>
                    </div>
                </template>
                <label v-else class="relative block">
                    <Search class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <input
                        :value="values[filter.key]"
                        type="search"
                        :placeholder="t(filter.placeholder ?? 'Search')"
                        class="h-10 w-full rounded-md border bg-background pr-9 pl-9 text-sm"
                        @input="update(filter.key, ($event.target as HTMLInputElement).value)"
                    />
                    <button
                        v-if="values[filter.key]"
                        type="button"
                        :aria-label="t('Clear search')"
                        class="absolute top-1/2 right-2 -translate-y-1/2 rounded p-1 text-muted-foreground hover:text-foreground"
                        @click="update(filter.key, '')"
                    >
                        ×
                    </button>
                </label>
            </section>
        </div>
        <div class="flex justify-end gap-2">
            <Button variant="ghost" type="button" @click="$emit('cancel')">{{ t('Cancel') }}</Button>
            <Button type="submit">{{ t('Apply') }}</Button>
        </div>
    </form>
</template>
