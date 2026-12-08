<script setup lang="ts">
import { LoaderCircle, QrCode } from '@lucide/vue';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        provider?: 'static' | 'midtrans' | string;
        enabled?: boolean;
        imageUrl?: string | null;
        label?: string | null;
        instructions?: string | null;
        requiresManualProof?: boolean;
        expiresAt?: string | null;
        orderId?: string | null;
        loading?: boolean;
        error?: string | null;
        compact?: boolean;
    }>(),
    {
        provider: 'static',
        enabled: true,
        imageUrl: null,
        label: 'Pembayaran QRIS',
        instructions: null,
        requiresManualProof: true,
        expiresAt: null,
        orderId: null,
        loading: false,
        error: null,
        compact: false,
    },
);

const configured = computed(() => Boolean(props.imageUrl));
const isMidtrans = computed(() => props.provider === 'midtrans');
</script>

<template>
    <section
        v-if="props.enabled"
        class="grid gap-4 rounded-xl border border-border bg-card p-4 md:grid-cols-[auto_1fr] md:items-center"
        :class="props.compact ? 'md:grid-cols-[9rem_1fr]' : 'md:grid-cols-[12rem_1fr]'"
        aria-labelledby="qris-payment-title"
    >
        <div
            class="mx-auto flex aspect-square w-full max-w-48 items-center justify-center overflow-hidden rounded-xl border bg-background p-3"
        >
            <div v-if="props.loading" class="grid place-items-center gap-2 text-center text-muted-foreground">
                <LoaderCircle class="size-10 animate-spin" aria-hidden="true" />
                <span class="text-xs font-medium">Memuat QRIS...</span>
            </div>
            <img
                v-else-if="configured"
                :src="String(props.imageUrl)"
                :alt="`${props.label || 'Pembayaran QRIS'} resmi`"
                class="h-full w-full object-contain"
            />
            <div
                v-else
                class="grid place-items-center gap-2 text-center text-muted-foreground"
                aria-label="Placeholder QRIS belum dikonfigurasi"
            >
                <QrCode class="size-20" aria-hidden="true" />
                <span class="text-xs font-semibold tracking-wider uppercase">QRIS belum dikonfigurasi</span>
            </div>
        </div>

        <div class="grid gap-2">
            <div>
                <p class="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                    {{ isMidtrans ? 'QRIS Midtrans (otomatis)' : 'Pembayaran statis' }}
                </p>
                <h2 id="qris-payment-title" class="text-lg font-semibold">{{ props.label || 'Pembayaran QRIS' }}</h2>
            </div>

            <div
                v-if="props.error"
                class="rounded-lg border border-destructive/40 bg-destructive/10 p-3 text-sm leading-6 text-destructive"
            >
                {{ props.error }}
            </div>
            <p v-else-if="configured" class="text-sm leading-6 text-muted-foreground">
                {{
                    props.instructions ||
                    (isMidtrans
                        ? 'Pindai QRIS Midtrans di bawah. Pembayaran akan terverifikasi otomatis setelah transaksi berhasil.'
                        : 'Pindai QRIS, lakukan pembayaran sesuai nominal tagihan, lalu unggah bukti untuk direview admin.')
                }}
            </p>
            <div
                v-else
                class="rounded-lg border border-dashed border-amber-500/50 bg-amber-500/10 p-3 text-sm leading-6"
            >
                QRIS resmi belum diunggah. Gambar ini hanya placeholder dan tidak dapat digunakan untuk pembayaran.
            </div>

            <p v-if="props.orderId && isMidtrans" class="text-xs text-muted-foreground">
                Referensi: <span class="font-mono">{{ props.orderId }}</span>
            </p>
            <p v-if="props.expiresAt" class="text-xs text-muted-foreground">
                Berlaku hingga: <span class="font-medium">{{ props.expiresAt }}</span>
            </p>
            <p class="text-xs text-muted-foreground">
                {{
                    props.requiresManualProof
                        ? 'Pembayaran QRIS statis aktif. Saldo berubah setelah bukti pembayaran disetujui admin.'
                        : 'Pembayaran terhubung ke Midtrans dan akan tercatat otomatis setelah settlement.'
                }}
            </p>
        </div>
    </section>
</template>
