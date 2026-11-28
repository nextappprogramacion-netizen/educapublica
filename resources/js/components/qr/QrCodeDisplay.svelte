<script lang="ts">
    import Download from '@lucide/svelte/icons/download';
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
        size === 'sm' ? 'w-24 h-24' : size === 'lg' ? 'w-60 h-60' : 'w-44 h-44',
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
        class="relative flex items-center justify-center border border-[#dee2e6] bg-white p-3 dark:border-neutral-700 dark:bg-white"
    >
        {#if qrDataUri}
            <img
                src={qrDataUri}
                alt={studentName ? `Código QR de ${studentName}` : 'Código QR de Identificación'}
                class="{sizeClasses} object-contain"
            />
        {:else}
            <div class="{sizeClasses} flex flex-col items-center justify-center text-[#6c757d]">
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
                class="inline-flex h-7 items-center gap-1.5 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold text-[#4c4c4c] transition-colors hover:bg-[#f8f9fa] hover:text-[#212529] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800"
            >
                <Download class="size-3.5" />
                Descargar PNG
            </button>
        </div>
    {/if}
</div>
