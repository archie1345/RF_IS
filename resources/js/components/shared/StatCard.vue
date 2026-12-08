<script setup lang="ts">
const props = defineProps<{
    label: string;
    value: string;
    detail: string;
    tone?: 'neutral' | 'success' | 'warning' | 'danger' | 'info';
}>();

const dotClasses = {
    neutral: 'bg-slate-400',
    success: 'bg-emerald-500',
    warning: 'bg-amber-500',
    danger: 'bg-rose-500',
    info: 'bg-sky-500',
} as const;
</script>

<template>
    <div class="rounded-xl border bg-card p-4 text-card-foreground">
        <p class="flex items-center gap-2 text-sm text-muted-foreground">
            <span :class="['size-2 shrink-0 rounded-full', dotClasses[props.tone ?? 'neutral']]" />
            {{ props.label }}
        </p>
        <p class="mt-2 text-2xl font-semibold tracking-tight">{{ props.value }}</p>
        <p class="mt-0.5 text-xs text-muted-foreground">{{ props.detail }}</p>
    </div>
</template>
