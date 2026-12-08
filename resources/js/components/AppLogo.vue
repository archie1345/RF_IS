<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
</script>

<template>
    <span class="flex w-full min-w-0 items-center justify-center overflow-hidden">
        <AppLogoIcon
            variant="full"
            decorative
            class="h-9 w-auto max-w-[10.5rem] group-data-[collapsible=icon]:hidden"
        />
        <AppLogoIcon variant="mark" decorative class="hidden size-7 group-data-[collapsible=icon]:block" />
    </span>
</template>
