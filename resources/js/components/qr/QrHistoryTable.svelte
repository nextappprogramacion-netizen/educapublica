<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import QrStatusBadge from '@/components/qr/QrStatusBadge.svelte';
    import qrRoutes from '@/routes/qr';
    import type { StudentQrCode } from '@/types';

    type SortColumn = 'student' | 'status' | 'issued';
    type SortDirection = 'ascending' | 'descending';

    let {
        records,
    }: {
        records: StudentQrCode[];
    } = $props();

    const textCollator = new Intl.Collator('es', {
        numeric: true,
        sensitivity: 'base',
    });

    let sortColumn = $state<SortColumn | null>(null);
    let sortDirection = $state<SortDirection>('ascending');
    let sortAnnouncement = $state('');

    function toggleSort(column: SortColumn, label: string) {
        if (sortColumn === column) {
            sortDirection =
                sortDirection === 'ascending' ? 'descending' : 'ascending';
        } else {
            sortColumn = column;
            sortDirection = 'ascending';
        }
        sortAnnouncement = `Ordenado por ${label}, ${sortDirection === 'ascending' ? 'ascendente' : 'descendente'}`;
    }

    const sortedRecords = $derived.by(() => {
        if (!sortColumn) return records;
        const factor = sortDirection === 'ascending' ? 1 : -1;
        return [...records].sort((a, b) => {
            if (sortColumn === 'status') {
                return (
                    factor *
                    textCollator.compare(a.status ?? '', b.status ?? '')
                );
            }
            if (sortColumn === 'issued') {
                return (
                    factor *
                    (new Date(a.issued_at).getTime() -
                        new Date(b.issued_at).getTime())
                );
            }
            return (
                factor *
                textCollator.compare(
                    a.student?.full_name ?? '',
                    b.student?.full_name ?? '',
                )
            );
        });
    });

    function getStatusDot(status?: string): string {
        if (status === 'ACTIVE') return 'bg-[#00A09D]';
        if (status === 'REVOKED') return 'bg-rose-500';
        if (status === 'EXPIRED') return 'bg-amber-500';
        return 'bg-[#adb5bd]';
    }
</script>

<p role="status" class="sr-only-status">{sortAnnouncement}</p>

<div class="min-h-full bg-white dark:bg-neutral-900">
    <div class="overflow-x-auto">
        <table
            class="w-full min-w-[780px] border-collapse text-left text-[13px]"
        >
            <thead class="sticky top-0 z-10">
                <tr
                    class="border-b border-[#dee2e6] bg-[#f8f9fa] text-[12px] font-bold text-[#4c4c4c] dark:border-neutral-800 dark:bg-neutral-800/80 dark:text-neutral-200"
                >
                    <th
                        scope="col"
                        aria-sort={sortColumn === 'student'
                            ? sortDirection
                            : undefined}
                        class="sortable-th"
                    >
                        <button
                            type="button"
                            onclick={() => toggleSort('student', 'Alumno')}
                            class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                        >
                            <span>Alumno</span>
                            <span aria-hidden="true" class="sort-indicator"></span>
                        </button>
                    </th>
                    <th
                        scope="col"
                        aria-sort={sortColumn === 'status'
                            ? sortDirection
                            : undefined}
                        class="sortable-th"
                    >
                        <button
                            type="button"
                            onclick={() => toggleSort('status', 'Estado')}
                            class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                        >
                            <span>Estado</span>
                            <span aria-hidden="true" class="sort-indicator"></span>
                        </button>
                    </th>
                    <th
                        scope="col"
                        aria-sort={sortColumn === 'issued'
                            ? sortDirection
                            : undefined}
                        class="sortable-th"
                    >
                        <button
                            type="button"
                            onclick={() =>
                                toggleSort('issued', 'Fecha Emisión')}
                            class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                        >
                            <span>Fecha Emisión</span>
                            <span aria-hidden="true" class="sort-indicator"></span>
                        </button>
                    </th>
                    <th scope="col" class="px-4 py-2.5 font-bold">
                        Emitido Por
                    </th>
                    <th scope="col" class="px-4 py-2.5 font-bold">
                        Revocación
                    </th>
                    <th scope="col" class="px-4 py-2.5 text-right font-bold">
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#eceef0] dark:divide-neutral-800">
                {#each sortedRecords as record (record.id)}
                    <tr
                        class="even:bg-[#fcfcfc] hover:bg-[#eef7f7]/60 dark:even:bg-neutral-900/60 dark:hover:bg-neutral-800/50"
                    >
                        <th
                            scope="row"
                            class="px-4 py-2.5 font-normal text-[#212529] dark:text-white"
                        >
                            <div class="flex items-center gap-2.5">
                                <span
                                    aria-hidden="true"
                                    class="h-2 w-2 shrink-0 {getStatusDot(
                                        record.status,
                                    )}"
                                ></span>
                                <div>
                                    <div class="flex flex-wrap items-baseline">
                                        <span class="font-semibold">
                                            {record.student?.full_name ||
                                                'Alumno no disponible'}
                                        </span>
                                        {#if record.student?.code}
                                            <span class="mx-1 text-[#adb5bd]">
                                                ·
                                            </span>
                                            <span
                                                class="font-mono text-xs font-semibold text-[#00A09D] dark:text-teal-400"
                                            >
                                                {record.student.code}
                                            </span>
                                        {/if}
                                    </div>
                                    {#if record.student?.current_enrollment?.classroom?.full_name}
                                        <div
                                            class="text-xs text-[#6c757d] dark:text-neutral-400"
                                        >
                                            {record.student.current_enrollment
                                                .classroom.full_name}{#if record.student.current_enrollment.classroom.shift?.name} · Turno {record.student.current_enrollment.classroom.shift.name}{/if}
                                        </div>
                                    {/if}
                                </div>
                            </div>
                        </th>
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            <QrStatusBadge status={record.status} />
                        </td>
                        <td
                            class="px-4 py-2.5 whitespace-nowrap tabular-nums text-xs text-[#4c4c4c] dark:text-neutral-300"
                        >
                            {new Date(record.issued_at).toLocaleString('es-PE', {
                                day: '2-digit',
                                month: '2-digit',
                                year: 'numeric',
                                hour: '2-digit',
                                minute: '2-digit',
                            })}
                        </td>
                        <td
                            class="px-4 py-2.5 whitespace-nowrap text-xs text-[#6c757d]"
                        >
                            {record.creator?.name || 'Sistema'}
                        </td>
                        <td class="px-4 py-2.5 text-xs">
                            {#if record.status === 'REVOKED'}
                                <div
                                    class="font-medium text-rose-700 dark:text-rose-400"
                                >
                                    {record.revocation_reason ||
                                        'Sin motivo especificado'}
                                </div>
                                <div class="mt-0.5 text-[11px] text-[#6c757d]">
                                    Por: {record.revoker?.name || 'Operador'}
                                </div>
                            {:else}
                                <span class="italic text-[#8f8f8f]">—</span>
                            {/if}
                        </td>
                        <td class="px-4 py-2.5 text-right whitespace-nowrap">
                            {#if record.student}
                                <Link
                                    href={qrRoutes.show({
                                        student: record.student.id,
                                    })}
                                    class="border border-[#ced4da] bg-white px-2 py-0.5 text-[11px] font-medium text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                >
                                    Ver ficha
                                </Link>
                            {/if}
                        </td>
                    </tr>
                {:else}
                    <tr>
                        <td
                            colspan="6"
                            class="px-4 py-12 text-center text-xs text-[#6c757d]"
                        >
                            No se registran identificaciones QR en este periodo.
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>
</div>

<style>
    .sr-only-status {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip-path: inset(50%);
        white-space: nowrap;
    }

    .sortable-th {
        padding: 0;
    }

    .sort-indicator::before {
        content: '↕';
        font-size: 0.7rem;
        opacity: 0.4;
    }

    th[aria-sort='ascending'] .sort-indicator::before {
        content: '↑';
        opacity: 1;
        color: #00a09d;
    }

    th[aria-sort='descending'] .sort-indicator::before {
        content: '↓';
        opacity: 1;
        color: #00a09d;
    }
</style>
