<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import Eye from '@lucide/svelte/icons/eye';
    import MoreVertical from '@lucide/svelte/icons/more-vertical';
    import Pencil from '@lucide/svelte/icons/pencil';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import UserCheck from '@lucide/svelte/icons/user-check';
    import UserX from '@lucide/svelte/icons/user-x';
    import studentsRoutes from '@/routes/students';
    import type { PaginatedData, Student } from '@/types';
    import StudentAvatar from './StudentAvatar.svelte';
    import StudentStatusBadge from './StudentStatusBadge.svelte';

    let {
        students,
        onChangeStatus,
    }: {
        students: PaginatedData<Student>;
        onChangeStatus?: (student: Student) => void;
    } = $props();
</script>

<div class="overflow-hidden rounded-xl border border-neutral-200/80 bg-white shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-neutral-600 dark:text-neutral-300">
            <thead class="border-b border-neutral-200 bg-neutral-50/75 text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:border-neutral-800 dark:bg-neutral-800/50 dark:text-neutral-400">
                <tr>
                    <th scope="col" class="py-3.5 pl-4 pr-2">Foto</th>
                    <th scope="col" class="px-3 py-3.5">Código</th>
                    <th scope="col" class="px-3 py-3.5">Apellidos y Nombres</th>
                    <th scope="col" class="px-3 py-3.5">Documento</th>
                    <th scope="col" class="px-3 py-3.5">Nivel</th>
                    <th scope="col" class="px-3 py-3.5">Grado & Sec.</th>
                    <th scope="col" class="px-3 py-3.5">Estado</th>
                    <th scope="col" class="py-3.5 pl-3 pr-4 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200/70 dark:divide-neutral-800/60">
                {#if students.data.length === 0}
                    <tr>
                        <td colspan="8" class="py-12 text-center text-neutral-400 dark:text-neutral-500">
                            <div class="flex flex-col items-center justify-center gap-2">
                                <span class="rounded-full bg-neutral-100 p-3 text-neutral-400 dark:bg-neutral-800">
                                    <UserX class="size-6" />
                                </span>
                                <p class="text-sm font-semibold text-neutral-700 dark:text-neutral-300">No se encontraron alumnos</p>
                                <p class="text-xs text-neutral-400">Intenta ajustar los filtros de búsqueda o registra un nuevo alumno.</p>
                            </div>
                        </td>
                    </tr>
                {:else}
                    {#each students.data as student (student.id)}
                        {@const currentClass = student.current_enrollment?.classroom}
                        {@const currentLevel = currentClass?.educational_level}
                        <tr class="transition-colors hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40">
                            <!-- Photo -->
                            <td class="py-3 pl-4 pr-2">
                                <StudentAvatar
                                    src={student.photo_url}
                                    name={student.full_name}
                                    size="sm"
                                />
                            </td>

                            <!-- Code -->
                            <td class="px-3 py-3 font-mono font-semibold text-neutral-900 dark:text-white">
                                {student.code}
                            </td>

                            <!-- Names -->
                            <td class="px-3 py-3">
                                <div class="font-medium text-neutral-900 dark:text-neutral-100">
                                    {student.last_name}, {student.first_name}
                                </div>
                                {#if student.email}
                                    <div class="text-[11px] text-neutral-400 lowercase">
                                        {student.email}
                                    </div>
                                {/if}
                            </td>

                            <!-- Document -->
                            <td class="px-3 py-3 whitespace-nowrap">
                                {#if student.document_number}
                                    <span class="inline-flex items-center gap-1 font-medium text-neutral-700 dark:text-neutral-300">
                                        <span class="text-[10px] uppercase text-neutral-400 font-semibold">{student.document_type || 'DOC'}:</span>
                                        {student.document_number}
                                    </span>
                                {:else}
                                    <span class="text-neutral-400 italic">Sin documento</span>
                                {/if}
                            </td>

                            <!-- Level -->
                            <td class="px-3 py-3 whitespace-nowrap">
                                {#if currentLevel}
                                    <span class="inline-flex rounded-md bg-neutral-100 px-2 py-0.5 text-[11px] font-medium text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300">
                                        {currentLevel.name}
                                    </span>
                                {:else}
                                    <span class="text-neutral-400 italic">-</span>
                                {/if}
                            </td>

                            <!-- Grade & Section -->
                            <td class="px-3 py-3 whitespace-nowrap font-medium text-neutral-800 dark:text-neutral-200">
                                {#if currentClass}
                                    {currentClass.grade} - {currentClass.section}
                                {:else}
                                    <span class="text-neutral-400 italic">Sin aula asignada</span>
                                {/if}
                            </td>

                            <!-- Status -->
                            <td class="px-3 py-3 whitespace-nowrap">
                                <StudentStatusBadge status={student.status} size="sm" />
                            </td>

                            <!-- Actions -->
                            <td class="py-3 pl-3 pr-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <Link
                                        href={studentsRoutes.show({ student: student.id })}
                                        title="Ver expediente"
                                        class="inline-flex size-7 items-center justify-center rounded-lg text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800 dark:hover:text-white"
                                    >
                                        <Eye class="size-4" />
                                    </Link>
                                    <Link
                                        href={studentsRoutes.edit({ student: student.id })}
                                        title="Editar datos"
                                        class="inline-flex size-7 items-center justify-center rounded-lg text-blue-600 hover:bg-blue-50 dark:text-blue-400 dark:hover:bg-blue-950/40"
                                    >
                                        <Pencil class="size-4" />
                                    </Link>
                                    {#if onChangeStatus}
                                        <button
                                            type="button"
                                            onclick={() => onChangeStatus?.(student)}
                                            title="Cambiar estado"
                                            class="inline-flex size-7 items-center justify-center rounded-lg text-amber-600 hover:bg-amber-50 dark:text-amber-400 dark:hover:bg-amber-950/40"
                                        >
                                            <RefreshCw class="size-3.5" />
                                        </button>
                                    {/if}
                                </div>
                            </td>
                        </tr>
                    {/each}
                {/if}
            </tbody>
        </table>
    </div>

    <!-- Server-side Pagination -->
    {#if students.total > 0}
        <div class="flex flex-col items-center justify-between gap-3 border-t border-neutral-200 px-4 py-3 sm:flex-row dark:border-neutral-800">
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Mostrando <span class="font-semibold text-neutral-700 dark:text-neutral-200">{students.from || 0}</span> a
                <span class="font-semibold text-neutral-700 dark:text-neutral-200">{students.to || 0}</span> de
                <span class="font-semibold text-neutral-700 dark:text-neutral-200">{students.total}</span> alumnos
            </p>

            <div class="inline-flex items-center gap-1">
                {#each students.links as link}
                    {#if link.label.includes('Previous') || link.label.includes('Anterior')}
                        <button
                            type="button"
                            disabled={!link.url}
                            onclick={() => link.url && router.visit(link.url, { preserveScroll: true, preserveState: true })}
                            class="inline-flex size-8 items-center justify-center rounded-lg border border-neutral-300 text-neutral-600 hover:bg-neutral-50 disabled:opacity-40 disabled:cursor-not-allowed dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800"
                        >
                            <ChevronLeft class="size-4" />
                        </button>
                    {:else if link.label.includes('Next') || link.label.includes('Siguiente')}
                        <button
                            type="button"
                            disabled={!link.url}
                            onclick={() => link.url && router.visit(link.url, { preserveScroll: true, preserveState: true })}
                            class="inline-flex size-8 items-center justify-center rounded-lg border border-neutral-300 text-neutral-600 hover:bg-neutral-50 disabled:opacity-40 disabled:cursor-not-allowed dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800"
                        >
                            <ChevronRight class="size-4" />
                        </button>
                    {:else}
                        <button
                            type="button"
                            disabled={!link.url}
                            onclick={() => link.url && router.visit(link.url, { preserveScroll: true, preserveState: true })}
                            class="inline-flex size-8 items-center justify-center rounded-lg text-xs font-medium transition-colors {link.active ? 'bg-blue-600 text-white font-semibold' : 'border border-neutral-300 text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800'}"
                        >
                            {@html link.label}
                        </button>
                    {/if}
                {/each}
            </div>
        </div>
    {/if}
</div>
