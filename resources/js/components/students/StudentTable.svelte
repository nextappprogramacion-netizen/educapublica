<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import ArrowUpDown from '@lucide/svelte/icons/arrow-up-down';
    import Bell from '@lucide/svelte/icons/bell';
    import FileText from '@lucide/svelte/icons/file-text';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Phone from '@lucide/svelte/icons/phone';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import Star from '@lucide/svelte/icons/star';
    import type { SvelteSet } from 'svelte/reactivity';
    import institutionalRoutes from '@/routes/institutional';
    import type { PaginatedData, Student } from '@/types';

    export type StudentGroupByOption =
        | 'none'
        | 'level'
        | 'classroom'
        | 'shift'
        | 'status';

    type SortColumn = 'code' | 'student';
    type SortDirection = 'ascending' | 'descending';

    let {
        students,
        rows,
        selectedIds,
        favoriteIds,
        groupBy = 'none',
        onToggleSelectAll,
        onToggleRowSelect,
        onToggleFavorite,
        onChangeStatus,
    }: {
        students: PaginatedData<Student>;
        rows: Student[];
        selectedIds: SvelteSet<number>;
        favoriteIds: SvelteSet<number>;
        groupBy?: StudentGroupByOption;
        onToggleSelectAll: (visibleRows: Student[]) => void;
        onToggleRowSelect: (id: number) => void;
        onToggleFavorite: (id: number) => void;
        onChangeStatus?: (student: Student) => void;
    } = $props();

    const textCollator = new Intl.Collator('es', {
        numeric: true,
        sensitivity: 'base',
    });

    let sortColumn = $state<SortColumn>('student');
    let sortDirection = $state<SortDirection>('ascending');
    let isRefreshing = $state(false);

    function toggleSort(column: SortColumn) {
        if (sortColumn === column) {
            sortDirection =
                sortDirection === 'ascending' ? 'descending' : 'ascending';
        } else {
            sortColumn = column;
            sortDirection = 'ascending';
        }
    }

    const sortedRows = $derived.by(() => {
        const factor = sortDirection === 'ascending' ? 1 : -1;
        return [...rows].sort((a, b) => {
            if (sortColumn === 'code') {
                return factor * textCollator.compare(a.code ?? '', b.code ?? '');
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

    const groupedRows = $derived.by(() => {
        if (groupBy === 'none') {
            return [{ label: '', items: sortedRows }];
        }

        const groups = new Map<string, Student[]>();
        for (const student of sortedRows) {
            const cls = student.current_enrollment?.classroom;
            let key = 'Sin asignar';

            if (groupBy === 'level') {
                key = cls?.educational_level?.name
                    ? formatDisplayCase(cls.educational_level.name)
                    : 'Sin nivel asignado';
            } else if (groupBy === 'classroom') {
                key = cls
                    ? `${cls.educational_level?.name ? `${formatDisplayCase(cls.educational_level.name)} · ` : ''}${cls.grade} "${cls.section}"`
                    : 'Sin aula asignada';
            } else if (groupBy === 'shift') {
                key = cls?.shift?.name
                    ? formatDisplayCase(cls.shift.name)
                    : 'Sin turno asignado';
            } else if (groupBy === 'status') {
                key = getConditionLabel(student.status);
            }

            if (!groups.has(key)) {
                groups.set(key, []);
            }
            groups.get(key)!.push(student);
        }

        return Array.from(groups.entries()).map(([label, items]) => ({
            label,
            items,
        }));
    });

    const allVisibleSelected = $derived(
        sortedRows.length > 0 &&
            sortedRows.every((s) => selectedIds.has(s.id)),
    );

    function formatDisplayCase(value?: string | null): string {
        if (!value) return '—';
        return value
            .toLowerCase()
            .replace(/(^|\s)\S/g, (char) => char.toUpperCase());
    }

    function getInitials(student: Student): string {
        const first = (student.last_name || '').trim().charAt(0);
        const second = (student.first_name || '').trim().charAt(0);
        return (first + second || 'AL').toUpperCase();
    }

    function getAvatarPalette(student: Student): string {
        if (!isStudentValidated(student)) {
            return 'bg-[#fee2e2] text-[#b91c1c] dark:bg-rose-950/70 dark:text-rose-200';
        }
        const palettes = [
            'bg-[#f3e8ff] text-[#6b21a8] dark:bg-purple-950/70 dark:text-purple-200',
            'bg-[#ccfbf1] text-[#0f766e] dark:bg-teal-950/70 dark:text-teal-200',
            'bg-[#e0e7ff] text-[#3730a3] dark:bg-indigo-950/70 dark:text-indigo-200',
            'bg-[#e0f2fe] text-[#0369a1] dark:bg-sky-950/70 dark:text-sky-200',
            'bg-[#fce7f3] text-[#9d174d] dark:bg-pink-950/70 dark:text-pink-200',
        ];
        return palettes[student.id % palettes.length];
    }

    function getLevelPillClass(code?: string | null, name?: string | null): string {
        const ref = `${code ?? ''} ${name ?? ''}`.toUpperCase();
        if (ref.includes('SEC')) {
            return 'border-[#e9d5ff] bg-[#f5ebff] text-[#714B67] dark:border-purple-800 dark:bg-purple-950/60 dark:text-purple-200';
        }
        if (ref.includes('PRI')) {
            return 'border-[#bae6fd] bg-[#e0f2fe] text-[#0369a1] dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-200';
        }
        if (ref.includes('INI')) {
            return 'border-[#c7d2fe] bg-[#eef2ff] text-[#4338ca] dark:border-indigo-800 dark:bg-indigo-950/60 dark:text-indigo-200';
        }
        return 'border-[#e2e8f0] bg-[#f8fafc] text-[#475569] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300';
    }

    function getConditionLabel(status?: string): string {
        switch ((status ?? '').toUpperCase()) {
            case 'ACTIVE':
                return 'Regular';
            case 'INACTIVE':
                return 'Inactivo';
            case 'WITHDRAWN':
                return 'Retirado';
            default:
                return status || 'Regular';
        }
    }

    function getConditionPillClass(status?: string): string {
        switch ((status ?? '').toUpperCase()) {
            case 'ACTIVE':
                return 'bg-[#f1f5f9] text-[#334155] border border-[#e2e8f0] dark:bg-neutral-800 dark:text-neutral-200 dark:border-neutral-700';
            case 'INACTIVE':
                return 'bg-[#fef3c7] text-[#92400e] border border-[#fde68a] dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800';
            case 'WITHDRAWN':
                return 'bg-[#fee2e2] text-[#991b1b] border border-[#fecaca] dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800';
            default:
                return 'bg-[#f1f5f9] text-[#475569] border border-[#e2e8f0]';
        }
    }

    function getObservationText(student: Student): string | null {
        const missing: string[] = [];
        if (!student.document_number) missing.push('Falta DNI');
        if (!student.current_enrollment?.classroom) missing.push('Sin aula asignada');
        if (student.status === 'INACTIVE') missing.push('Alumno inactivo');
        if (student.status === 'WITHDRAWN') missing.push('Alumno retirado');
        return missing.length > 0 ? missing.join(' · ') : null;
    }

    function isStudentValidated(student: Student): boolean {
        return (
            student.status === 'ACTIVE' &&
            Boolean(student.document_number) &&
            Boolean(student.current_enrollment?.classroom)
        );
    }

    function getStudentSubtitle(student: Student): string {
        const obs = getObservationText(student);
        if (obs) return obs;

        const enrolledAt = student.current_enrollment?.enrolled_at;
        const year = enrolledAt
            ? String(enrolledAt).slice(0, 4)
            : student.current_enrollment?.school_year?.name ??
              String(student.created_at ?? '').slice(0, 4);

        const qrLabel = student.active_qr_code ? 'QR Activo' : 'Sin QR';
        return year ? `Ingreso: ${year} · ${qrLabel}` : qrLabel;
    }

    function formatClassroomShort(student: Student): string {
        const cls = student.current_enrollment?.classroom;
        if (!cls) return 'Sin asignar';

        const lvlCode = (cls.educational_level?.code ?? '').toUpperCase();
        const shortLvl = lvlCode.includes('INI')
            ? 'Ini'
            : lvlCode.includes('PRI')
              ? 'Prim'
              : lvlCode.includes('SEC')
                ? 'Sec'
                : '';
        const cleanGrade = cls.grade.replace(/grado/gi, '').trim();
        return `${cleanGrade}${shortLvl ? ` ${shortLvl}` : ''} "${cls.section}"`;
    }

    const visibleValidatedCount = $derived(
        sortedRows.filter((s) => isStudentValidated(s)).length,
    );
    const visibleObservedCount = $derived(
        sortedRows.length - visibleValidatedCount,
    );

    function refreshList() {
        isRefreshing = true;
        router.reload({
            onFinish: () => {
                isRefreshing = false;
            },
        });
    }
</script>

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden rounded-[6px] border border-[#dde1ea] bg-white shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
>
    <div class="min-h-0 flex-1 overflow-auto">
        <table class="w-full min-w-[1060px] border-collapse text-left text-xs">
            <thead
                class="sticky top-0 z-10 border-b border-[#dde1ec] bg-[#eef0f7] text-[11px] font-bold tracking-wide text-[#4b5563] uppercase dark:border-neutral-800 dark:bg-neutral-800 dark:text-neutral-200"
            >
                <tr>
                    <th scope="col" class="w-10 px-3 py-2.5 text-center">
                        <input
                            type="checkbox"
                            checked={allVisibleSelected}
                            onchange={() => onToggleSelectAll(sortedRows)}
                            aria-label="Seleccionar todos los estudiantes"
                            class="h-3.5 w-3.5 rounded-[2px] border-[#cbd5e1] accent-[#714B67]"
                        />
                    </th>
                    <th
                        scope="col"
                        aria-sort={sortColumn === 'code'
                            ? sortDirection
                            : undefined}
                        class="w-36 px-2.5 py-2.5"
                    >
                        <button
                            type="button"
                            onclick={() => toggleSort('code')}
                            class="inline-flex items-center gap-1 font-bold uppercase hover:text-[#714B67]"
                        >
                            <span>Cód. Modular / ID</span>
                            <ArrowUpDown class="h-3 w-3 text-[#6b7280]" />
                        </button>
                    </th>
                    <th
                        scope="col"
                        aria-sort={sortColumn === 'student'
                            ? sortDirection
                            : undefined}
                        class="min-w-[260px] px-2.5 py-2.5"
                    >
                        <button
                            type="button"
                            onclick={() => toggleSort('student')}
                            class="inline-flex items-center gap-1 font-bold uppercase hover:text-[#714B67]"
                        >
                            <span>Estudiante (Apellidos y Nombres)</span>
                            <span class="text-[#6b7280]">
                                {sortColumn === 'student'
                                    ? sortDirection === 'ascending'
                                        ? '↑'
                                        : '↓'
                                    : '↕'}
                            </span>
                        </button>
                    </th>
                    <th scope="col" class="w-24 px-2.5 py-2.5">DNI</th>
                    <th scope="col" class="w-28 px-2.5 py-2.5">Nivel</th>
                    <th scope="col" class="w-32 px-2.5 py-2.5">
                        Grado &amp; Sección
                    </th>
                    <th scope="col" class="min-w-[180px] px-2.5 py-2.5">
                        Tutor / Apoderado Legal
                    </th>
                    <th scope="col" class="w-28 px-2.5 py-2.5">Condición</th>
                    <th scope="col" class="w-32 px-2.5 py-2.5">
                        Estado / Validación
                    </th>
                    <th scope="col" class="w-24 px-2.5 py-2.5 text-center">
                        Acción
                    </th>
                </tr>
            </thead>
            <tbody
                class="divide-y divide-[#eef0f5] bg-white dark:divide-neutral-800 dark:bg-neutral-900"
            >
                {#each groupedRows as group (group.label)}
                    {#if group.label}
                        <tr
                            class="bg-[#f8f9fc] font-semibold text-[#4b5563] dark:bg-neutral-800/60 dark:text-neutral-200"
                        >
                            <td colspan="10" class="px-4 py-2 text-xs">
                                {group.label} ({group.items.length})
                            </td>
                        </tr>
                    {/if}

                    {#each group.items as student (student.id)}
                        {@const cls = student.current_enrollment?.classroom}
                        {@const lvl = cls?.educational_level}
                        {@const validated = isStudentValidated(student)}
                        {@const obsText = getObservationText(student)}
                        <tr
                            class="group transition hover:bg-[#f7f9fc] dark:hover:bg-neutral-800/50"
                        >
                            <!-- Checkbox -->
                            <td class="px-3 py-2.5 text-center">
                                <input
                                    type="checkbox"
                                    checked={selectedIds.has(student.id)}
                                    onchange={() =>
                                        onToggleRowSelect(student.id)}
                                    aria-label="Seleccionar {student.last_name}, {student.first_name}"
                                    class="h-3.5 w-3.5 rounded-[2px] border-[#cbd5e1] accent-[#714B67]"
                                />
                            </td>

                            <!-- Código -->
                            <td
                                class="px-2.5 py-2.5 font-mono text-[11px] font-medium text-[#6b7280] dark:text-neutral-400"
                            >
                                <Link
                                    href={institutionalRoutes.students.show({
                                        student: student.id,
                                    })}
                                    class="hover:text-[#714B67] hover:underline"
                                >
                                    {student.code}
                                </Link>
                            </td>

                            <!-- Estudiante -->
                            <td class="px-2.5 py-2.5">
                                <div class="flex items-center gap-2.5">
                                    {#if student.photo_url}
                                        <img
                                            src={student.photo_url}
                                            alt={student.full_name}
                                            class="h-8 w-8 shrink-0 rounded-full object-cover ring-1 ring-[#e2e8f0] dark:ring-neutral-700"
                                        />
                                    {:else}
                                        <span
                                            aria-hidden="true"
                                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {getAvatarPalette(
                                                student,
                                            )}"
                                        >
                                            {getInitials(student)}
                                        </span>
                                    {/if}
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5">
                                            <Link
                                                href={institutionalRoutes.students.show({
                                                    student: student.id,
                                                })}
                                                class="truncate text-[12.5px] font-semibold text-[#111827] hover:text-[#714B67] dark:text-white dark:hover:text-purple-300"
                                            >
                                                {student.last_name},
                                                {student.first_name}
                                            </Link>
                                            <button
                                                type="button"
                                                onclick={() =>
                                                    onToggleFavorite(
                                                        student.id,
                                                    )}
                                                title="Marcar favorito"
                                                class="opacity-0 transition group-hover:opacity-100 {favoriteIds.has(
                                                    student.id,
                                                )
                                                    ? '!opacity-100'
                                                    : ''}"
                                            >
                                                <Star
                                                    class="h-3 w-3 {favoriteIds.has(
                                                        student.id,
                                                    )
                                                        ? 'fill-amber-400 text-amber-500'
                                                        : 'text-[#9ca3af]'}"
                                                />
                                            </button>
                                        </div>
                                        <p
                                            class="truncate text-[11px] {obsText
                                                ? 'font-medium text-[#b91c1c] dark:text-rose-400'
                                                : student.active_qr_code
                                                  ? 'text-[#0f766e] dark:text-teal-400'
                                                  : 'text-[#6b7280] dark:text-neutral-400'}"
                                        >
                                            {getStudentSubtitle(student)}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <!-- DNI -->
                            <td
                                class="px-2.5 py-2.5 font-mono text-[11.5px] text-[#374151] tabular-nums dark:text-neutral-300"
                            >
                                {#if student.document_number}
                                    {student.document_number}
                                {:else}
                                    <span class="text-[#9ca3af] italic">—</span>
                                {/if}
                            </td>

                            <!-- Nivel -->
                            <td class="px-2.5 py-2.5">
                                {#if lvl}
                                    <span
                                        class="inline-flex items-center rounded-[4px] border px-2 py-0.5 text-[11px] font-medium {getLevelPillClass(
                                            lvl.code,
                                            lvl.name,
                                        )}"
                                    >
                                        {formatDisplayCase(lvl.name)}
                                    </span>
                                {:else}
                                    <span class="text-[#9ca3af]">—</span>
                                {/if}
                            </td>

                            <!-- Grado & Sección -->
                            <td
                                class="px-2.5 py-2.5 text-[12px] font-medium text-[#111827] dark:text-neutral-200"
                            >
                                {#if cls}
                                    <span>{formatClassroomShort(student)}</span>
                                    {#if cls.shift}
                                        <div
                                            class="text-[10.5px] font-normal text-[#6b7280] dark:text-neutral-400"
                                        >
                                            {formatDisplayCase(cls.shift.name)}
                                        </div>
                                    {/if}
                                {:else}
                                    <span class="text-[#9ca3af] italic">
                                        Sin asignar
                                    </span>
                                {/if}
                            </td>

                            <!-- Tutor / Apoderado Legal -->
                            <td class="px-2.5 py-2.5">
                                {#if student.guardian_name || student.guardian_phone || student.phone}
                                    <div class="min-w-0">
                                        <p
                                            class="truncate text-[12px] font-medium text-[#1f2937] dark:text-neutral-200"
                                        >
                                            {student.guardian_name
                                                ? formatDisplayCase(
                                                      student.guardian_name,
                                                  )
                                                : 'Sin apoderado'}
                                            {#if student.guardian_relationship}
                                                <span
                                                    class="font-normal text-[#6b7280]"
                                                >
                                                    ({formatDisplayCase(
                                                        student.guardian_relationship,
                                                    )})
                                                </span>
                                            {/if}
                                        </p>
                                        {#if student.guardian_phone || student.phone}
                                            <p
                                                class="mt-0.5 inline-flex items-center gap-1 text-[11px] text-[#6b7280] tabular-nums dark:text-neutral-400"
                                            >
                                                <Phone
                                                    class="h-2.5 w-2.5 shrink-0"
                                                />
                                                <span>
                                                    {student.guardian_phone ||
                                                        student.phone}
                                                </span>
                                            </p>
                                        {/if}
                                    </div>
                                {:else}
                                    <span class="text-[#9ca3af] italic">
                                        Sin apoderado
                                    </span>
                                {/if}
                            </td>

                            <!-- Condición -->
                            <td class="px-2.5 py-2.5">
                                <span
                                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-medium {getConditionPillClass(
                                        student.status,
                                    )}"
                                >
                                    {getConditionLabel(student.status)}
                                </span>
                            </td>

                            <!-- Estado / Validación -->
                            <td class="px-2.5 py-2.5">
                                {#if validated}
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full bg-[#d1f5f0] px-2.5 py-0.5 text-[11px] font-semibold text-[#0f766e] dark:bg-teal-950/60 dark:text-teal-300"
                                    >
                                        <span
                                            class="h-1.5 w-1.5 rounded-full bg-[#14b8a6]"
                                        ></span>
                                        <span>Validado</span>
                                    </span>
                                {:else}
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full bg-[#fee2e2] px-2.5 py-0.5 text-[11px] font-semibold text-[#b91c1c] dark:bg-rose-950/60 dark:text-rose-300"
                                    >
                                        <span
                                            class="h-1.5 w-1.5 rounded-full bg-[#ef4444]"
                                        ></span>
                                        <span>En Revisión</span>
                                    </span>
                                {/if}
                            </td>

                            <!-- Acción -->
                            <td class="px-2.5 py-2.5 text-center">
                                <div
                                    class="inline-flex items-center justify-center gap-1"
                                >
                                    {#if !validated}
                                        <button
                                            type="button"
                                            onclick={() =>
                                                onChangeStatus?.(student)}
                                            title="Cambiar estado / revisar observación"
                                            aria-label="Revisar {student.last_name}, {student.first_name}"
                                            class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-[4px] border border-rose-200 bg-rose-50 text-rose-600 transition hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-300"
                                        >
                                            <Bell class="h-3.5 w-3.5" />
                                        </button>
                                    {/if}
                                    <Link
                                        href={institutionalRoutes.students.show({
                                            student: student.id,
                                        })}
                                        title="Ver ficha del estudiante"
                                        aria-label="Ver ficha de {student.last_name}, {student.first_name}"
                                        class="inline-flex h-7 w-7 items-center justify-center rounded-[4px] border border-[#e2e6f0] bg-white text-[#4b5563] transition hover:border-[#714B67] hover:bg-[#f4edf2] hover:text-[#714B67] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 dark:hover:border-purple-500 dark:hover:text-purple-300"
                                    >
                                        <FileText class="h-3.5 w-3.5" />
                                    </Link>
                                    <Link
                                        href={institutionalRoutes.students.edit({
                                            student: student.id,
                                        })}
                                        title="Editar estudiante"
                                        aria-label="Editar {student.last_name}, {student.first_name}"
                                        class="inline-flex h-7 w-7 items-center justify-center rounded-[4px] border border-[#e2e6f0] bg-white text-[#4b5563] transition hover:border-[#00A09D] hover:bg-[#e6f6f5] hover:text-[#007a78] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 dark:hover:border-teal-500 dark:hover:text-teal-300"
                                    >
                                        <Pencil class="h-3.5 w-3.5" />
                                    </Link>
                                    {#if validated}
                                        <button
                                            type="button"
                                            onclick={() =>
                                                onChangeStatus?.(student)}
                                            title="Cambiar estado"
                                            aria-label="Cambiar estado de {student.last_name}, {student.first_name}"
                                            class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-[4px] border border-[#e2e6f0] bg-white text-[#4b5563] transition hover:border-[#714B67] hover:bg-[#f4edf2] hover:text-[#714B67] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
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
                                colspan="10"
                                class="px-6 py-12 text-center text-xs text-[#6b7280]"
                            >
                                No se encontraron estudiantes con los filtros
                                seleccionados.
                            </td>
                        </tr>
                    {/each}
                {/each}
            </tbody>
        </table>
    </div>

    <!-- Bottom Summary Strip inside Table Card (matching reference image) -->
    <div
        class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-[#e5e7eb] bg-[#f8f9fc] px-4 py-2 text-xs text-[#4b5563] dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300"
    >
        <div class="flex flex-wrap items-center gap-4">
            <span class="font-semibold text-[#111827] dark:text-white">
                Mostrando {sortedRows.length} de {students.total} estudiantes
            </span>
            <span
                class="inline-flex items-center gap-1.5 font-medium text-[#0f766e] dark:text-teal-300"
            >
                <span class="h-2 w-2 rounded-full bg-[#14b8a6]"></span>
                <span>{visibleValidatedCount} Validados</span>
            </span>
            <span
                class="inline-flex items-center gap-1.5 font-medium text-[#b91c1c] dark:text-rose-400"
            >
                <span class="h-2 w-2 rounded-full bg-[#ef4444]"></span>
                <span>{visibleObservedCount} En Revisión / Faltante</span>
            </span>
        </div>

        <button
            type="button"
            onclick={refreshList}
            disabled={isRefreshing}
            class="inline-flex cursor-pointer items-center gap-1.5 font-medium text-[#374151] transition hover:text-[#714B67] disabled:opacity-50 dark:text-neutral-300 dark:hover:text-purple-300"
        >
            <RefreshCw
                class="h-3.5 w-3.5 {isRefreshing ? 'animate-spin' : ''}"
            />
            <span>Refrescar Lista</span>
        </button>
    </div>
</div>
