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
            class="inline-flex size-7 items-center justify-center border border-transparent text-[#4c4c4c] transition-colors hover:border-[#ced4da] hover:bg-white hover:text-[#00A09D] dark:text-neutral-400 dark:hover:border-neutral-700 dark:hover:bg-neutral-800 dark:hover:text-teal-400"
        >
            <FileDown class="size-3.5" />
        </a>

        <Link
            href={qrRoutes.card({ student: student.id })}
            title="Vista previa e Imprimir"
            class="inline-flex size-7 items-center justify-center border border-transparent text-[#4c4c4c] transition-colors hover:border-[#ced4da] hover:bg-white hover:text-[#00A09D] dark:text-neutral-400 dark:hover:border-neutral-700 dark:hover:bg-neutral-800 dark:hover:text-teal-400"
        >
            <Printer class="size-3.5" />
        </Link>
    {/if}

    <Link
        href={qrRoutes.show({ student: student.id })}
        title="Ver Ficha QR"
        class="inline-flex size-7 items-center justify-center border border-transparent text-[#4c4c4c] transition-colors hover:border-[#ced4da] hover:bg-white hover:text-[#714B67] dark:text-neutral-400 dark:hover:border-neutral-700 dark:hover:bg-neutral-800 dark:hover:text-purple-300"
    >
        <Eye class="size-3.5" />
    </Link>

    <DropdownMenu>
        <DropdownMenuTrigger asChild>
            {#snippet children(props)}
                <button
                    {...props}
                    type="button"
                    aria-label="Más acciones"
                    class="inline-flex size-7 items-center justify-center border border-transparent text-[#4c4c4c] transition-colors hover:border-[#ced4da] hover:bg-white hover:text-[#212529] dark:text-neutral-400 dark:hover:border-neutral-700 dark:hover:bg-neutral-800 dark:hover:text-white"
                >
                    <MoreVertical class="size-3.5" />
                </button>
            {/snippet}
        </DropdownMenuTrigger>
        <DropdownMenuContent
            align="end"
            class="w-52 rounded-none border border-[#dee2e6] bg-white p-1 text-[13px] shadow-md dark:border-neutral-800 dark:bg-neutral-900"
        >
            <DropdownMenuGroup>
                <DropdownMenuLabel class="px-2 py-1 text-[11px] font-semibold uppercase tracking-wider text-[#6c757d]">
                    Identificación QR
                </DropdownMenuLabel>
                <DropdownMenuItem asChild>
                    {#snippet children(props)}
                        <Link
                            {...props}
                            href={qrRoutes.show({ student: student.id })}
                            class="flex items-center gap-2 rounded-none px-2 py-1.5 text-[13px]"
                        >
                            <QrCode class="size-3.5 text-[#00A09D]" />
                            <span>Detalle de Identificación</span>
                        </Link>
                    {/snippet}
                </DropdownMenuItem>

                {#if hasActiveQr}
                    <DropdownMenuItem asChild>
                        {#snippet children(props)}
                            <Link
                                {...props}
                                href={qrRoutes.card({ student: student.id })}
                                class="flex items-center gap-2 rounded-none px-2 py-1.5 text-[13px]"
                            >
                                <Printer class="size-3.5 text-[#4c4c4c] dark:text-neutral-400" />
                                <span>Ver Carnet Escolar</span>
                            </Link>
                        {/snippet}
                    </DropdownMenuItem>

                    <DropdownMenuItem asChild>
                        {#snippet children(props)}
                            <a
                                {...props}
                                href={toUrl(qrRoutes.card.pdf({ student: student.id }))}
                                class="flex items-center gap-2 rounded-none px-2 py-1.5 text-[13px]"
                            >
                                <FileDown class="size-3.5 text-[#4c4c4c] dark:text-neutral-400" />
                                <span>Descargar PDF</span>
                            </a>
                        {/snippet}
                    </DropdownMenuItem>

                    <DropdownMenuSeparator class="bg-[#eceef0] dark:bg-neutral-800" />

                    <DropdownMenuItem asChild>
                        {#snippet children(props)}
                            <button
                                type="button"
                                class="flex w-full items-center gap-2 rounded-none px-2 py-1.5 text-[13px] text-amber-700 dark:text-amber-400"
                                onclick={() => {
                                    props.onClick?.();
                                    onRegenerate?.(student);
                                }}
                            >
                                <RefreshCw class="size-3.5" />
                                <span>Regenerar Código QR</span>
                            </button>
                        {/snippet}
                    </DropdownMenuItem>

                    <DropdownMenuItem asChild>
                        {#snippet children(props)}
                            <button
                                type="button"
                                class="flex w-full items-center gap-2 rounded-none px-2 py-1.5 text-[13px] text-rose-700 dark:text-rose-400"
                                onclick={() => {
                                    props.onClick?.();
                                    onRevoke?.(student);
                                }}
                            >
                                <Trash2 class="size-3.5" />
                                <span>Revocar Identificación</span>
                            </button>
                        {/snippet}
                    </DropdownMenuItem>
                {:else}
                    <DropdownMenuItem asChild>
                        {#snippet children(props)}
                            <button
                                type="button"
                                class="flex w-full items-center gap-2 rounded-none px-2 py-1.5 text-[13px] font-semibold text-[#00A09D] dark:text-teal-400"
                                onclick={() => {
                                    props.onClick?.();
                                    onGenerate?.(student);
                                }}
                            >
                                <QrCode class="size-3.5" />
                                <span>Generar Código QR</span>
                            </button>
                        {/snippet}
                    </DropdownMenuItem>
                {/if}
            </DropdownMenuGroup>
        </DropdownMenuContent>
    </DropdownMenu>
</div>
