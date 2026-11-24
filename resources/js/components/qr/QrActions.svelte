<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Eye from '@lucide/svelte/icons/eye';
    import FileDown from '@lucide/svelte/icons/file-down';
    import MoreVertical from '@lucide/svelte/icons/more-vertical';
    import Printer from '@lucide/svelte/icons/printer';
    import QrCode from '@lucide/svelte/icons/qr-code';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuGroup,
        DropdownMenuItem,
        DropdownMenuLabel,
        DropdownMenuSeparator,
        DropdownMenuTrigger,
    } from '@/components/ui/dropdown-menu';
    import { toUrl } from '@/lib/utils';
    import qrRoutes from '@/routes/qr';
    import type { Student } from '@/types';

    let {
        student,
        onGenerate,
        onRevoke,
        onRegenerate,
    }: {
        student: Student;
        onGenerate?: (student: Student) => void;
        onRevoke?: (student: Student) => void;
        onRegenerate?: (student: Student) => void;
    } = $props();

    const hasActiveQr = $derived(Boolean(student.active_qr_code));
</script>

<div class="flex items-center justify-end gap-1">
    {#if hasActiveQr}
        <a
            href={toUrl(qrRoutes.card.pdf({ student: student.id }))}
            title="Descargar Carnet PDF"
            class="inline-flex size-8 items-center justify-center rounded-lg text-neutral-600 transition-colors hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800 dark:hover:text-white"
        >
            <FileDown class="size-4" />
        </a>

        <Link
            href={qrRoutes.card({ student: student.id })}
            title="Vista previa e Imprimir"
            class="inline-flex size-8 items-center justify-center rounded-lg text-neutral-600 transition-colors hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800 dark:hover:text-white"
        >
            <Printer class="size-4" />
        </Link>
    {/if}

    <Link
        href={qrRoutes.show({ student: student.id })}
        title="Ver Ficha QR"
        class="inline-flex size-8 items-center justify-center rounded-lg text-neutral-600 transition-colors hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800 dark:hover:text-white"
    >
        <Eye class="size-4" />
    </Link>

    <DropdownMenu>
        <DropdownMenuTrigger asChild>
            {#snippet children(props)}
                <button
                    {...props}
                    type="button"
                    class="inline-flex size-8 items-center justify-center rounded-lg text-neutral-600 transition-colors hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800 dark:hover:text-white"
                >
                    <MoreVertical class="size-4" />
                </button>
            {/snippet}
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-52">
            <DropdownMenuGroup>
                <DropdownMenuLabel>Identificación QR</DropdownMenuLabel>
                <DropdownMenuItem asChild>
                    {#snippet children(props)}
                        <Link {...props} href={qrRoutes.show({ student: student.id })} class="flex items-center gap-2">
                            <QrCode class="size-4 text-blue-600" />
                            <span>Detalle de Identificación</span>
                        </Link>
                    {/snippet}
                </DropdownMenuItem>

                {#if hasActiveQr}
                    <DropdownMenuItem asChild>
                        {#snippet children(props)}
                            <Link {...props} href={qrRoutes.card({ student: student.id })} class="flex items-center gap-2">
                                <Printer class="size-4" />
                                <span>Ver Carnet Escolar</span>
                            </Link>
                        {/snippet}
                    </DropdownMenuItem>

                    <DropdownMenuItem asChild>
                        {#snippet children(props)}
                            <a {...props} href={toUrl(qrRoutes.card.pdf({ student: student.id }))} class="flex items-center gap-2">
                                <FileDown class="size-4" />
                                <span>Descargar PDF</span>
                            </a>
                        {/snippet}
                    </DropdownMenuItem>

                    <DropdownMenuSeparator />

                    <DropdownMenuItem asChild>
                        {#snippet children(props)}
                            <button
                                type="button"
                                class="flex w-full items-center gap-2 text-amber-600 dark:text-amber-400"
                                onclick={() => { props.onClick?.(); onRegenerate?.(student); }}
                            >
                                <RefreshCw class="size-4" />
                                <span>Regenerar Código QR</span>
                            </button>
                        {/snippet}
                    </DropdownMenuItem>

                    <DropdownMenuItem asChild>
                        {#snippet children(props)}
                            <button
                                type="button"
                                class="flex w-full items-center gap-2 text-rose-600 dark:text-rose-400"
                                onclick={() => { props.onClick?.(); onRevoke?.(student); }}
                            >
                                <Trash2 class="size-4" />
                                <span>Revocar Identificación</span>
                            </button>
                        {/snippet}
                    </DropdownMenuItem>
                {:else}
                    <DropdownMenuItem asChild>
                        {#snippet children(props)}
                            <button
                                type="button"
                                class="flex w-full items-center gap-2 font-semibold text-blue-600 dark:text-blue-400"
                                onclick={() => { props.onClick?.(); onGenerate?.(student); }}
                            >
                                <QrCode class="size-4" />
                                <span>Generar Código QR</span>
                            </button>
                        {/snippet}
                    </DropdownMenuItem>
                {/if}
            </DropdownMenuGroup>
        </DropdownMenuContent>
    </DropdownMenu>
</div>
