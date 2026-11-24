<script lang="ts">
    import Download from '@lucide/svelte/icons/download';
    import Printer from '@lucide/svelte/icons/printer';
    import QrCodeIcon from '@lucide/svelte/icons/qr-code';

    let {
        qrDataUri,
        studentName,
        studentCode,
        size = 'md',
        showActions = true,
    }: {
        qrDataUri: string;
        studentName?: string;
        studentCode?: string;
        size?: 'sm' | 'md' | 'lg';
        showActions?: boolean;
    } = $props();

    const sizeClasses = $derived(
        size === 'sm' ? 'w-24 h-24' : size === 'lg' ? 'w-64 h-64' : 'w-44 h-44'
    );

    function downloadPng() {
        const link = document.createElement('a');
        link.href = qrDataUri;
        link.download = `QR-${studentCode || 'codigo'}.png`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
</script>

<div class="flex flex-col items-center gap-3">
    <div
        class="relative flex items-center justify-center rounded-2xl border-2 border-neutral-200 bg-white p-3 shadow-sm dark:border-neutral-800 dark:bg-white"
    >
        {#if qrDataUri}
            <img
                src={qrDataUri}
                alt="Código QR de Identificación"
                class="{sizeClasses} object-contain transition-transform hover:scale-105"
            />
        {:else}
            <div class="{sizeClasses} flex flex-col items-center justify-center text-neutral-400">
                <QrCodeIcon class="size-10 stroke-1" />
                <span class="mt-2 text-xs">Sin código QR</span>
            </div>
        {/if}
    </div>

    {#if showActions && qrDataUri}
        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick={downloadPng}
                class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-semibold text-neutral-700 shadow-2xs hover:bg-neutral-50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800"
            >
                <Download class="size-3.5" />
                Descargar PNG
            </button>
        </div>
    {/if}
</div>
