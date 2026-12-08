<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { AlertCircle, ArrowLeft, Home, RefreshCw } from '@lucide/vue';
import { computed } from 'vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import { httpStatusPresentation } from '@/lib/httpStatuses';

const props = defineProps<{
    status: number;
    statusText?: string | null;
    title?: string;
    message?: string;
    diagnosis?: string;
}>();

const { t } = useI18n();

const configuredStatus = computed(() => httpStatusPresentation(props.status, props.statusText));
const category = computed(() => configuredStatus.value.category);
const title = computed(() => props.title ?? configuredStatus.value.title);
const message = computed(() => props.message ?? configuredStatus.value.message);
const diagnosis = computed(() => props.diagnosis ?? configuredStatus.value.diagnosis);
const isError = computed(() => props.status >= 400);
const homeLabel = computed(() => t(props.status === 401 ? 'Go to sign in' : 'Go to home'));
const homeHref = computed(() => (props.status === 401 ? '/login' : '/'));

function goBack() {
    if (window.history.length > 1) {
        window.history.back();
        return;
    }

    window.location.assign(homeHref.value);
}

function reloadPage() {
    window.location.reload();
}
</script>

<template>
    <Head :title="`${status} - ${t(title)}`" />

    <main v-translate class="flex min-h-screen items-center justify-center bg-background px-4 py-10 text-foreground">
        <section class="grid w-full max-w-2xl gap-6 rounded-xl border bg-card p-6 sm:p-8">
            <div class="space-y-3">
                <div class="flex items-center gap-2 text-xs font-medium text-muted-foreground">
                    <AlertCircle class="size-4 shrink-0" :class="isError ? 'text-destructive' : 'text-foreground'" />
                    <span>{{ t(category) }} · HTTP {{ status }}</span>
                </div>

                <div class="space-y-1.5">
                    <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ t(title) }}</h1>
                    <p class="max-w-xl text-sm leading-6 text-muted-foreground">{{ t(message) }}</p>
                </div>
            </div>

            <Alert :variant="isError ? 'destructive' : 'default'">
                <AlertCircle class="size-4" />
                <AlertTitle>{{ t(isError ? 'What happened' : 'Response details') }}</AlertTitle>
                <AlertDescription>
                    {{ t(diagnosis) }}
                </AlertDescription>
            </Alert>

            <div class="flex flex-col gap-3 border-t border-border/70 pt-5 sm:flex-row sm:flex-wrap">
                <Button type="button" variant="outline" class="w-full sm:w-auto" @click="goBack">
                    <ArrowLeft class="size-4" />
                    {{ t('Go back') }}
                </Button>
                <Button type="button" variant="outline" class="w-full sm:w-auto" @click="reloadPage">
                    <RefreshCw class="size-4" />
                    {{ t('Try again') }}
                </Button>
                <Button as-child class="w-full sm:w-auto">
                    <Link :href="homeHref">
                        <Home class="size-4" />
                        {{ homeLabel }}
                    </Link>
                </Button>
            </div>

            <p class="text-xs leading-5 text-muted-foreground">
                {{
                    t(
                        'Keep the HTTP code when reporting an unexpected response to an administrator. Avoid repeatedly submitting the same action while the underlying problem is still occurring.',
                    )
                }}
            </p>
        </section>
    </main>
</template>
