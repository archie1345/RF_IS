<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { useI18n } from '@/composables/useI18n';
import { cn } from '@/lib/utils';
import type { StatusTone } from '@/types/resource-table';

const props = withDefaults(
    defineProps<{
        label: string;
        tone?: StatusTone;
    }>(),
    {
        tone: 'neutral',
    },
);
const { t } = useI18n();

const toneClasses = {
    neutral: 'bg-muted text-muted-foreground',
    success: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    warning: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
    danger: 'bg-rose-500/10 text-rose-700 dark:text-rose-300',
    info: 'bg-sky-500/10 text-sky-700 dark:text-sky-300',
} as const;
</script>

<template>
    <Badge
        variant="outline"
        :class="cn('rounded-full border-transparent px-2.5 py-0.5 text-xs font-medium', toneClasses[props.tone])"
    >
        {{ t(props.label) }}
    </Badge>
</template>
