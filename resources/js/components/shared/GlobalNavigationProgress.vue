<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';

const isVisible = ref(false);
let activeVisits = 0;
let showTimer: number | null = null;
let hideTimer: number | null = null;
let removeStart: (() => void) | null = null;
let removeFinish: (() => void) | null = null;
let removeCancel: (() => void) | null = null;
let removeError: (() => void) | null = null;
let removeInvalid: (() => void) | null = null;
let removeException: (() => void) | null = null;

function clearTimers(): void {
    if (showTimer !== null) {
        window.clearTimeout(showTimer);
        showTimer = null;
    }
    if (hideTimer !== null) {
        window.clearTimeout(hideTimer);
        hideTimer = null;
    }
}

function scheduleShow(): void {
    clearTimers();
    if (isVisible.value) {
        return;
    }
    showTimer = window.setTimeout(() => {
        showTimer = null;
        if (activeVisits > 0) {
            isVisible.value = true;
        }
    }, 120);
}

function scheduleHide(): void {
    clearTimers();
    hideTimer = window.setTimeout(() => {
        hideTimer = null;
        isVisible.value = false;
    }, 160);
}

function handleResetAndHide(): void {
    activeVisits = 0;
    scheduleHide();
}

onMounted(() => {
    removeStart = router.on('start', (event) => {
        if (event.detail.visit.showProgress === false || event.detail.visit.prefetch) {
            return;
        }
        activeVisits += 1;
        scheduleShow();
    });
    removeFinish = router.on('finish', (event) => {
        if (event.detail.visit.showProgress === false || event.detail.visit.prefetch) {
            return;
        }
        activeVisits = Math.max(0, activeVisits - 1);
        if (activeVisits === 0) {
            scheduleHide();
        }
    });
    removeCancel = router.on('cancel', handleResetAndHide);
    removeError = router.on('error', handleResetAndHide);
    removeInvalid = router.on('invalid', handleResetAndHide);
    removeException = router.on('exception', handleResetAndHide);
});

onBeforeUnmount(() => {
    removeStart?.();
    removeFinish?.();
    removeCancel?.();
    removeError?.();
    removeInvalid?.();
    removeException?.();
    clearTimers();
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="isVisible" class="pointer-events-none fixed inset-x-0 top-0 z-[240]" aria-hidden="true">
                <div class="h-[3px] overflow-hidden bg-primary/10">
                    <div
                        class="navigation-progress-bar h-full w-1/3 rounded-r-full bg-gradient-to-r from-primary via-primary/85 to-primary/25"
                    />
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.navigation-progress-bar {
    animation: navigation-progress 1.1s ease-in-out infinite;
    transform-origin: left center;
}

@keyframes navigation-progress {
    0% {
        transform: translateX(-20%) scaleX(0.65);
        opacity: 0.45;
    }
    50% {
        transform: translateX(95%) scaleX(1);
        opacity: 1;
    }
    100% {
        transform: translateX(240%) scaleX(0.65);
        opacity: 0.45;
    }
}
</style>
