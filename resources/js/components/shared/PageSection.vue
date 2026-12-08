<script setup lang="ts">
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();

defineProps<{
    title: string;
    description: string;
    /** Kept for API compatibility; intentionally not rendered. */
    eyebrow?: string;
}>();
</script>

<template>
    <section class="min-w-0 space-y-4">
        <div
            v-if="title || description || $slots.actions"
            class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
        >
            <div class="min-w-0 space-y-1">
                <h2 v-if="title" class="text-xl font-semibold tracking-tight break-words text-foreground sm:text-2xl">
                    {{ t(title) }}
                </h2>
                <p v-if="description" class="max-w-3xl text-sm leading-6 break-words text-muted-foreground">
                    {{ t(description) }}
                </p>
            </div>
            <div
                v-if="$slots.actions"
                class="grid w-full shrink-0 grid-cols-1 gap-2 sm:flex sm:w-auto sm:flex-wrap sm:items-center sm:justify-end [&>*]:w-full sm:[&>*]:w-auto"
            >
                <slot name="actions" />
            </div>
        </div>
        <slot />
    </section>
</template>
