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
        class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-600/20 dark:bg-emerald-950/50 dark:text-emerald-400 dark:ring-emerald-500/30 {className}"
    >
        <span class="size-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
        Activo
    </span>
{:else if normalizedStatus === 'REVOKED'}
    <span
        class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700 ring-1 ring-rose-600/20 dark:bg-rose-950/50 dark:text-rose-400 dark:ring-rose-500/30 {className}"
    >
        <span class="size-1.5 rounded-full bg-rose-500"></span>
        Revocado
    </span>
{:else if normalizedStatus === 'EXPIRED'}
    <span
        class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-amber-600/20 dark:bg-amber-950/50 dark:text-amber-400 dark:ring-amber-500/30 {className}"
    >
        <span class="size-1.5 rounded-full bg-amber-500"></span>
        Expirado
    </span>
{:else}
    <span
        class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-slate-400/20 dark:bg-slate-800 dark:text-slate-400 dark:ring-slate-700 {className}"
    >
        <span class="size-1.5 rounded-full bg-slate-400"></span>
        Sin QR
    </span>
{/if}
