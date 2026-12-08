<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { useI18n } from '@/composables/useI18n';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const { t } = useI18n();
</script>

<template>
    <div v-translate class="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10">
        <div class="w-full max-w-sm">
            <div class="flex flex-col gap-4">
                <div class="flex flex-col items-center gap-4">
                    <Link
                        :href="home()"
                        aria-label="Rhino Fighter Taekwondo"
                        class="flex flex-col items-center font-medium"
                    >
                        <div class="mb-1 flex h-16 w-40 items-center justify-center">
                            <AppLogoIcon variant="full" decorative class="h-full w-full" />
                        </div>
                    </Link>
                    <div class="space-y-2 text-center">
                        <h1 class="text-xl font-semibold">{{ t(title ?? '') }}</h1>
                        <p class="text-center text-sm text-muted-foreground">
                            {{ t(description ?? '') }}
                        </p>
                    </div>
                </div>
                <slot />
            </div>
        </div>
    </div>
</template>
