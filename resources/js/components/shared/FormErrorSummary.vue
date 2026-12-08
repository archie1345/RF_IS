<script setup lang="ts">
import { AlertTriangle } from '@lucide/vue';
import { computed } from 'vue';

type ErrorSource = Record<string, string | string[] | undefined | null>;

const props = withDefaults(
    defineProps<{
        errors?: ErrorSource;
        title?: string;
        description?: string;
    }>(),
    {
        title: 'Form Validation / Validasi Form',
        description:
            'Please review the fields below and fix the backend validation errors. / Periksa kolom berikut dan perbaiki error validasi backend.',
    },
);

const summary = computed(() =>
    Object.entries(props.errors ?? {}).flatMap(([field, value]) => {
        if (!value) return [];
        const messages = Array.isArray(value) ? value : [value];

        return messages
            .filter((message) => typeof message === 'string' && message.trim() !== '')
            .map((message) => ({
                field,
                message: message.trim(),
            }));
    }),
);
</script>

<template>
    <section v-if="summary.length > 0" class="rounded-lg border border-destructive/30 bg-destructive/5 p-4">
        <h2 class="flex items-center gap-2 text-sm font-semibold">
            <AlertTriangle class="size-4 shrink-0 text-destructive" />
            {{ title }}
        </h2>
        <p class="mt-1 text-sm text-muted-foreground">{{ description }}</p>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
            <li v-for="item in summary" :key="`${item.field}:${item.message}`">
                <span class="font-medium">{{ item.field }}</span>
                <span class="mx-1.5 text-muted-foreground">—</span>
                <span>{{ item.message }}</span>
            </li>
        </ul>
    </section>
</template>
