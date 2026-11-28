<script lang="ts">
    import type { QrCodeStatus } from '@/types';

    let {
        status,
        hasQr = true,
        class: className = '',
    }: {
        status?: QrCodeStatus | string;
        hasQr?: boolean;
        class?: string;
    } = $props();

    const normalizedStatus = $derived(!hasQr ? 'WITHOUT_QR' : status);
</script>

{#if normalizedStatus === 'ACTIVE'}
    <span
        class="inline-flex items-center gap-1.5 border border-[#00A09D]/40 bg-[#e6f6f5] px-2 py-0.5 text-[11px] font-semibold text-[#007a78] dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300 {className}"
    >
        <span class="size-1.5 bg-[#00A09D]"></span>
        Activo
    </span>
{:else if normalizedStatus === 'REVOKED'}
    <span
        class="inline-flex items-center gap-1.5 border border-rose-300 bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-300 {className}"
    >
        <span class="size-1.5 bg-rose-600"></span>
        Revocado
    </span>
{:else if normalizedStatus === 'EXPIRED'}
    <span
        class="inline-flex items-center gap-1.5 border border-amber-300 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300 {className}"
    >
        <span class="size-1.5 bg-amber-600"></span>
        Expirado
    </span>
{:else}
    <span
        class="inline-flex items-center gap-1.5 border border-[#ced4da] bg-[#f8f9fa] px-2 py-0.5 text-[11px] font-medium text-[#6c757d] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-400 {className}"
    >
        <span class="size-1.5 bg-[#adb5bd]"></span>
        Sin QR
    </span>
{/if}
