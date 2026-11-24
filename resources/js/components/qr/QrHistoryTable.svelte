<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Calendar from '@lucide/svelte/icons/calendar';
    import User from '@lucide/svelte/icons/user';
    import QrStatusBadge from '@/components/qr/QrStatusBadge.svelte';
    import qrRoutes from '@/routes/qr';
    import type { StudentQrCode } from '@/types';

    let {
        records,
    }: {
        records: StudentQrCode[];
    } = $props();
</script>

<div class="overflow-x-auto rounded-2xl border border-neutral-200/80 bg-white shadow-2xs dark:border-neutral-800 dark:bg-neutral-900">
    <table class="w-full text-left text-sm text-neutral-600 dark:text-neutral-300">
        <thead class="border-b border-neutral-200/80 bg-neutral-50/50 text-xs font-semibold text-neutral-500 uppercase tracking-wider dark:border-neutral-800 dark:bg-neutral-950/50 dark:text-neutral-400">
            <tr>
                <th class="px-4 py-3.5">Alumno</th>
                <th class="px-4 py-3.5">Código</th>
                <th class="px-4 py-3.5">Estado</th>
                <th class="px-4 py-3.5">Fecha Emisión</th>
                <th class="px-4 py-3.5">Emitido Por</th>
                <th class="px-4 py-3.5">Revocación</th>
                <th class="px-4 py-3.5 text-right">Acción</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-neutral-200/70 dark:divide-neutral-800">
            {#if records.length === 0}
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-sm text-neutral-400">
                        No se registran identificaciones QR en este periodo.
                    </td>
                </tr>
            {:else}
                {#each records as record (record.id)}
                    <tr class="hover:bg-neutral-50/50 transition-colors dark:hover:bg-neutral-800/50">
                        <td class="px-4 py-3.5">
                            <div class="font-bold text-neutral-900 dark:text-white">
                                {record.student?.full_name || 'Alumno no disponible'}
                            </div>
                            <div class="text-xs text-neutral-400">
                                {record.student?.current_enrollment?.classroom?.full_name || ''}
                            </div>
                        </td>
                        <td class="px-4 py-3.5 font-mono text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                            {record.student?.code || '-'}
                        </td>
                        <td class="px-4 py-3.5">
                            <QrStatusBadge status={record.status} />
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-600 dark:text-neutral-400">
                            {new Date(record.issued_at).toLocaleString('es-PE', {
                                day: '2-digit',
                                month: '2-digit',
                                year: 'numeric',
                                hour: '2-digit',
                                minute: '2-digit',
                            })}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-600 dark:text-neutral-400">
                            {record.creator?.name || 'Sistema'}
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            {#if record.status === 'REVOKED'}
                                <div class="text-rose-600 font-medium dark:text-rose-400">
                                    {record.revocation_reason || 'Sin motivo especificado'}
                                </div>
                                <div class="text-[11px] text-neutral-400 mt-0.5">
                                    Por: {record.revoker?.name || 'Operador'}
                                </div>
                            {:else}
                                <span class="text-neutral-400">-</span>
                            {/if}
                        </td>
                        <td class="px-4 py-3.5 text-right">
                            {#if record.student}
                                <Link
                                    href={qrRoutes.show({ student: record.student.id })}
                                    class="text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400"
                                >
                                    Ver Ficha
                                </Link>
                            {/if}
                        </td>
                    </tr>
                {/each}
            {/if}
        </tbody>
    </table>
</div>
