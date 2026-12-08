<script setup lang="ts">
import { computed } from 'vue';
import { cn } from '@/lib/utils';
import type { Props } from './AppLogoIcon.types';

defineOptions({
    inheritAttrs: false,
});

const props = withDefaults(defineProps<Props>(), {
    variant: 'full',
    decorative: false,
});

const src = computed(() => (props.variant === 'mark' ? '/favicon.svg' : '/rffull.svg'));
const altText = computed(() => (props.decorative ? '' : (props.alt ?? 'Rhino Fighter Taekwondo')));
</script>

<template>
    <img
        :src="src"
        :alt="altText"
        :aria-hidden="props.decorative ? 'true' : undefined"
        :class="
            cn(
                'block object-contain select-none dark:drop-shadow-[0_0_1.5px_rgba(255,255,255,0.45)]',
                props.className,
                props.class,
            )
        "
        v-bind="$attrs"
    />
</template>
