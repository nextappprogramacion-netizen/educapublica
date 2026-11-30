<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Clock from '@lucide/svelte/icons/clock';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import Pencil from '@lucide/svelte/icons/pencil';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import UserX from '@lucide/svelte/icons/user-x';
    import studentsRoutes from '@/routes/students';
    import type { PaginatedData, Student } from '@/types';
    import StudentAvatar from './StudentAvatar.svelte';
    import StudentStatusBadge from './StudentStatusBadge.svelte';

    type SortColumn = 'student' | 'age' | 'classroom' | 'shift' | 'status';
    type SortDirection = 'ascending' | 'descending';

    let {
        students,
        onChangeStatus,
    }: {
        students: PaginatedData<Student>;
        onChangeStatus?: (student: Student) => void;
    } = $props();

    const textCollator = new Intl.Collator('es', {
        numeric: true,
        sensitivity: 'base',
    });

    let sortColumn = $state<SortColumn | null>(null);
    let sortDirection = $state<SortDirection>('ascending');
    let sortAnnouncement = $state('');

    function calculateAge(birthDate?: string | null): number | null {
        if (!birthDate) return null;
        const datePart = String(birthDate).slice(0, 10);
        const parts = datePart.split('-').map(Number);
        if (parts.length !== 3 || parts.some(Number.isNaN)) return null;
        const [year, month, day] = parts;
        const today = new Date();
        let age = today.getFullYear() - year;
        const monthDiff = today.getMonth() + 1 - month;
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < day)) {
            age--;
        }
        return age >= 0 ? age : null;
    }

    function getStatusDot(status?: string): string {
        switch (status) {
            case 'ACTIVE':
                return 'bg-[#00A09D]';
            case 'INACTIVE':
                return 'bg-[#adb5bd]';
            case 'TRANSFERRED':
                return 'bg-amber-500';
            case 'WITHDRAWN':
                return 'bg-rose-500';
            case 'GRADUATED':
                return 'bg-[#714B67]';
            default:
                return 'bg-[#adb5bd]';
        }
    }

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

    const sortedStudents = $derived.by(() => {
        if (!sortColumn) return students.data;
        const factor = sortDirection === 'ascending' ? 1 : -1;
        return [...students.data].sort((a, b) => {
            if (sortColumn === 'age') {
                const ageA = calculateAge(a.birth_date) ?? -1;
                const ageB = calculateAge(b.birth_date) ?? -1;
                return factor * (ageA - ageB);
            }
            if (sortColumn === 'classroom') {
                const cA = a.current_enrollment?.classroom
                    ? `${a.current_enrollment.classroom.educational_level?.name ?? ''} ${a.current_enrollment.classroom.grade} ${a.current_enrollment.classroom.section}`
                    : 'zzz';
                const cB = b.current_enrollment?.classroom
                    ? `${b.current_enrollment.classroom.educational_level?.name ?? ''} ${b.current_enrollment.classroom.grade} ${b.current_enrollment.classroom.section}`
                    : 'zzz';
                return factor * textCollator.compare(cA, cB);
            }
            if (sortColumn === 'shift') {
                const sA = a.current_enrollment?.classroom?.shift?.name ?? 'zzz';
                const sB = b.current_enrollment?.classroom?.shift?.name ?? 'zzz';
                return factor * textCollator.compare(sA, sB);
            }
            if (sortColumn === 'status') {
                return (
                    factor *
                    textCollator.compare(a.status ?? '', b.status ?? '')
                );
            }
            return (
                factor *
                textCollator.compare(
                    `${a.last_name} ${a.first_name}`,
                    `${b.last_name} ${b.first_name}`,
                )
            );
        });
    });
</script>

<p role="status" class="sr-only-status">{sortAnnouncement}</p>

<div class="min-h-full bg-white dark:bg-neutral-900">
    <div class="overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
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
                    <th scope="col" class="px-4 py-2.5 font-bold">Documento</th>
                    <th
                        scope="col"
                        aria-sort={sortColumn === 'age'
                            ? sortDirection
                            : undefined}
                        class="sortable-th"
                    >
                        <button
                            type="button"
                            onclick={() => toggleSort('age', 'Edad')}
                            class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                        >
                            <span>Edad</span>
                            <span aria-hidden="true" class="sort-indicator"></span>
                        </button>
                    </th>
                    <th
                        scope="col"
                        aria-sort={sortColumn === 'classroom'
                            ? sortDirection
                            : undefined}
                        class="sortable-th"
                    >
                        <button
                            type="button"
                            onclick={() =>
                                toggleSort('classroom', 'Nivel y Aula')}
                            class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                        >
                            <span>Nivel y Aula</span>
                            <span aria-hidden="true" class="sort-indicator"></span>
                        </button>
                    </th>
                    <th
                        scope="col"
                        aria-sort={sortColumn === 'shift'
                            ? sortDirection
                            : undefined}
                        class="sortable-th"
                    >
                        <button
                            type="button"
                            onclick={() => toggleSort('shift', 'Turno')}
                            class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                        >
                            <span>Turno</span>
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
                        class="px-4 py-2.5 text-right font-bold"
                    >
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#eceef0] dark:divide-neutral-800">
                {#each sortedStudents as student (student.id)}
                    {@const currentClass = student.current_enrollment?.classroom}
                    {@const currentLevel = currentClass?.educational_level}
                    {@const studentAge = calculateAge(student.birth_date)}
                    <tr
                        class="even:bg-[#fcfcfc] hover:bg-[#eef7f7]/60 dark:even:bg-neutral-900/60 dark:hover:bg-neutral-800/50"
                    >
                        <!-- Student Identity (Primary Column) -->
                        <th
                            scope="row"
                            class="px-4 py-2.5 font-normal text-[#212529] dark:text-white"
                        >
                            <div class="flex items-center gap-2.5">
                                <span
                                    aria-hidden="true"
                                    class="h-2 w-2 shrink-0 {getStatusDot(student.status)}"
                                ></span>
                                <StudentAvatar
                                    src={student.photo_url}
                                    name={student.full_name}
                                    size="sm"
                                />
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-baseline">
                                        <Link
                                            href={studentsRoutes.show({
                                                student: student.id,
                                            })}
                                            class="font-semibold text-[#212529] hover:text-[#00A09D] dark:text-white dark:hover:text-teal-400"
                                        >
                                            {student.last_name}, {student.first_name}
                                        </Link>
                                        <span class="mx-1 text-[#adb5bd]">·</span>
                                        <Link
                                            href={studentsRoutes.show({
                                                student: student.id,
                                            })}
                                            class="font-mono text-xs font-semibold text-[#00A09D] hover:underline dark:text-teal-400"
                                        >
                                            {student.code}
                                        </Link>
                                    </div>
                                    {#if student.email}
                                        <div
                                            class="text-xs text-[#6c757d] dark:text-neutral-400"
                                        >
                                            {student.email}
                                        </div>
                                    {/if}
                                </div>
                            </div>
                        </th>

                        <!-- Document -->
                        <td
                            class="px-4 py-2.5 whitespace-nowrap text-xs text-[#4c4c4c] dark:text-neutral-300"
                        >
                            {#if student.document_number}
                                <span
                                    class="text-[10px] font-semibold uppercase text-[#6c757d]"
                                >
                                    {student.document_type || 'DOC'}
                                </span>
                                <span class="mx-1 text-[#adb5bd]">·</span>
                                <span class="font-mono font-medium">
                                    {student.document_number}
                                </span>
                            {:else}
                                <span class="italic text-[#8f8f8f]">—</span>
                            {/if}
                        </td>

                        <!-- Age -->
                        <td
                            class="px-4 py-2.5 whitespace-nowrap tabular-nums text-[#4c4c4c] dark:text-neutral-300"
                        >
                            {#if studentAge !== null}
                                <strong>{studentAge}</strong>
                                <span class="text-xs text-[#6c757d]">años</span>
                            {:else}
                                <span class="italic text-[#8f8f8f]">—</span>
                            {/if}
                        </td>

                        <!-- Level & Classroom -->
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            {#if currentClass}
                                <span
                                    class="inline-flex items-center gap-1.5 border border-[#dee2e6] bg-[#f8f9fa] px-2.5 py-0.5 text-xs text-[#4c4c4c] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                >
                                    <GraduationCap
                                        class="h-3 w-3 shrink-0 text-[#714B67] dark:text-purple-400"
                                    />
                                    <span class="font-medium">
                                        {currentClass.grade} "{currentClass.section}"
                                    </span>
                                    {#if currentLevel}
                                        <span class="text-[#adb5bd]">·</span>
                                        <span class="text-[#6c757d] dark:text-neutral-400">
                                            {currentLevel.name}
                                        </span>
                                    {/if}
                                </span>
                            {:else}
                                <span class="text-xs italic text-[#8f8f8f]">
                                    Sin aula asignada
                                </span>
                            {/if}
                        </td>

                        <!-- Shift (Turno) -->
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            {#if currentClass?.shift}
                                <span
                                    class="inline-flex items-center gap-1 border border-[#b3e5e4] bg-[#e6f6f5] px-2 py-0.5 text-[11px] font-semibold text-[#007a78] dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300"
                                >
                                    <Clock class="h-3 w-3 shrink-0" />
                                    <span>{currentClass.shift.name}</span>
                                </span>
                            {:else}
                                <span class="text-xs italic text-[#8f8f8f]">—</span>
                            {/if}
                        </td>

                        <!-- Status -->
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            <StudentStatusBadge
                                status={student.status}
                                size="sm"
                            />
                        </td>

                        <!-- Actions -->
                        <td class="px-4 py-2.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <Link
                                    href={studentsRoutes.show({
                                        student: student.id,
                                    })}
                                    class="border border-[#ced4da] bg-white px-2 py-0.5 text-[11px] font-medium text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                >
                                    Ver ficha
                                </Link>
                                <Link
                                    href={studentsRoutes.edit({
                                        student: student.id,
                                    })}
                                    title="Editar"
                                    class="p-1 text-[#6c757d] hover:bg-[#e9ecef] hover:text-[#00A09D] dark:hover:bg-neutral-800"
                                >
                                    <Pencil class="h-3.5 w-3.5" />
                                </Link>
                                {#if onChangeStatus}
                                    <button
                                        type="button"
                                        onclick={() =>
                                            onChangeStatus?.(student)}
                                        title="Cambiar estado"
                                        class="cursor-pointer p-1 text-[#6c757d] hover:bg-[#f4eef2] hover:text-[#714B67] dark:hover:bg-purple-950/50"
                                    >
                                        <RefreshCw class="h-3.5 w-3.5" />
                                    </button>
                                {/if}
                            </div>
                        </td>
                    </tr>
                {:else}
                    <tr>
                        <td
                            colspan="7"
                            class="px-4 py-12 text-center text-xs text-[#6c757d] dark:text-neutral-400"
                        >
                            <div
                                class="flex flex-col items-center justify-center gap-2"
                            >
                                <UserX class="h-6 w-6 opacity-40" />
                                <p>
                                    No se encontraron alumnos con los filtros
                                    seleccionados.
                                </p>
                            </div>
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
