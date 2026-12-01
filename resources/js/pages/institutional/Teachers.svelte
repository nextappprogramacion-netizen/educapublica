<script module lang="ts">
    import institutionalRoutes from '@/routes/institutional';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión Institucional',
                href: institutionalRoutes.structure.classrooms(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import BarChart3 from '@lucide/svelte/icons/bar-chart-3';
    import Calendar from '@lucide/svelte/icons/calendar';
    import ChevronDown from '@lucide/svelte/icons/chevron-down';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import Filter from '@lucide/svelte/icons/filter';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import Layers from '@lucide/svelte/icons/layers';
    import LayoutGrid from '@lucide/svelte/icons/layout-grid';
    import List from '@lucide/svelte/icons/list';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import Search from '@lucide/svelte/icons/search';
    import Settings from '@lucide/svelte/icons/settings';
    import SlidersHorizontal from '@lucide/svelte/icons/sliders-horizontal';
    import Star from '@lucide/svelte/icons/star';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import X from '@lucide/svelte/icons/x';
    import { onMount } from 'svelte';
    import { SvelteSet } from 'svelte/reactivity';
    import AppHead from '@/components/AppHead.svelte';
    import { toUrl } from '@/lib/utils';
    import type {
        EducationalLevel,
        SchoolShift,
        Teacher,
        TeacherSiagieStatus,
        TeacherStatus,
    } from '@/types/institutional';

    let {
        teachers = [],
        levels = [],
        shifts = [],
        canManage = true,
    }: {
        teachers: Teacher[];
        levels: EducationalLevel[];
        shifts: SchoolShift[];
        canManage?: boolean;
    } = $props();

    type QuickFilter =
        | 'all'
        | 'level'
        | 'tutors'
        | 'overload';
    type GroupByOption = 'none' | 'level' | 'specialty' | 'shift' | 'siagie';
    type ViewMode = 'kanban' | 'list' | 'calendar' | 'stats';

    let searchQuery = $state<string>('');
    let activeStatusChip = $state<TeacherStatus | null>('ACTIVE');
    let activeShiftIdChip = $state<number | null>(null);
    let activeSiagieChip = $state<TeacherSiagieStatus | null>(null);

    let quickFilter = $state<QuickFilter>('all');
    let selectedLevelId = $state<number | null>(null);
    let groupBy = $state<GroupByOption>('none');
    let onlyFavorites = $state<boolean>(false);
    let viewMode = $state<ViewMode>('list');
    let sortDirection = $state<'ascending' | 'descending'>('ascending');
    let currentPage = $state<number>(1);
    const pageSize = 12;

    let showActionMenu = $state<boolean>(false);
    let showAddFilterMenu = $state<boolean>(false);
    let showGroupByMenu = $state<boolean>(false);

    const FAVORITES_STORAGE_KEY = 'educa:institutional:teacher-favorites';
    const selectedIds = new SvelteSet<number>();
    const favoriteIds = new SvelteSet<number>();
    const failedPhotoIds = new SvelteSet<number>();

    let deletingTeacher = $state<Teacher | null>(null);
    let isDeleting = $state<boolean>(false);

    onMount(() => {
        try {
            const raw = window.localStorage.getItem(FAVORITES_STORAGE_KEY);
            if (!raw) return;
            const parsed = JSON.parse(raw);
            if (Array.isArray(parsed)) {
                for (const id of parsed) {
                    if (typeof id === 'number') favoriteIds.add(id);
                }
            }
        } catch {
            // Ignore storage read errors
        }
    });

    function persistFavorites() {
        try {
            window.localStorage.setItem(
                FAVORITES_STORAGE_KEY,
                JSON.stringify([...favoriteIds]),
            );
        } catch {
            // Ignore storage write errors
        }
    }

    function getSiagieLabel(status?: TeacherSiagieStatus | null): string {
        if (status === 'SYNCING') return 'En Sincronización';
        if (status === 'PENDING') return 'Pendiente';
        return 'Validado';
    }

    const nameCollator = new Intl.Collator('es', {
        numeric: true,
        sensitivity: 'base',
    });

    function normalizeText(value: string): string {
        return value
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();
    }

    function formatDisplayCase(value?: string | null): string {
        if (!value) return '—';
        return value.trim().toUpperCase();
    }

    function getShiftNameById(id: number | null): string {
        if (id === null) return '';
        const found = shifts.find((s) => s.id === id);
        return found ? formatDisplayCase(found.name) : '';
    }

    // Base set filtered by search bar chips (Status, Shift, SIAGIE) & search text
    const chipFilteredTeachers = $derived.by(() => {
        const term = normalizeText(searchQuery);
        return teachers.filter((t) => {
            if (activeStatusChip && t.status !== activeStatusChip) return false;
            if (
                activeShiftIdChip !== null &&
                t.school_shift_id !== activeShiftIdChip
            ) {
                return false;
            }
            if (activeSiagieChip && t.siagie_status !== activeSiagieChip) {
                return false;
            }
            if (onlyFavorites && !favoriteIds.has(t.id)) return false;
            if (!term) return true;
            const haystack = normalizeText(
                `${t.title ?? ''} ${t.first_name} ${t.last_name} ${t.code} ${t.document_number ?? ''} ${t.specialty ?? ''} ${t.email ?? ''} ${t.tutor_classroom ?? ''} ${(t.assigned_sections ?? []).join(' ')}`,
            );
            return haystack.includes(term);
        });
    });

    const filterCounts = $derived.by(() => {
        const byLevel = new Map<number, number>();
        let tutors = 0;
        let overload = 0;

        for (const t of chipFilteredTeachers) {
            if (t.educational_level_id) {
                byLevel.set(
                    t.educational_level_id,
                    (byLevel.get(t.educational_level_id) ?? 0) + 1,
                );
            }
            if (t.tutor_classroom && t.tutor_classroom.trim() !== '') {
                tutors += 1;
            }
            if ((t.weekly_hours ?? 0) > (t.max_weekly_hours || 30)) {
                overload += 1;
            }
        }

        return {
            all: chipFilteredTeachers.length,
            byLevel,
            tutors,
            overload,
        };
    });

    const filteredTeachers = $derived.by(() => {
        const dir = sortDirection === 'ascending' ? 1 : -1;

        return chipFilteredTeachers
            .filter((t) => {
                if (quickFilter === 'level' && selectedLevelId !== null) {
                    return t.educational_level_id === selectedLevelId;
                }
                if (quickFilter === 'tutors') {
                    return Boolean(
                        t.tutor_classroom && t.tutor_classroom.trim() !== '',
                    );
                }
                if (quickFilter === 'overload') {
                    return (t.weekly_hours ?? 0) > (t.max_weekly_hours || 30);
                }
                return true;
            })
            .sort((a, b) => {
                const lastCmp = nameCollator.compare(
                    `${a.first_name} ${a.last_name}`,
                    `${b.first_name} ${b.last_name}`,
                );
                return lastCmp * dir;
            });
    });

    const totalPages = $derived(
        Math.max(1, Math.ceil(filteredTeachers.length / pageSize)),
    );
    const safePage = $derived(Math.min(currentPage, totalPages));

    const paginatedTeachers = $derived.by(() => {
        if (groupBy !== 'none') return filteredTeachers;
        const start = (safePage - 1) * pageSize;
        return filteredTeachers.slice(start, start + pageSize);
    });

    const rangeStart = $derived(
        filteredTeachers.length === 0 ? 0 : (safePage - 1) * pageSize + 1,
    );
    const rangeEnd = $derived(
        groupBy !== 'none'
            ? filteredTeachers.length
            : Math.min(safePage * pageSize, filteredTeachers.length),
    );

    const groupedRows = $derived.by(() => {
        if (groupBy === 'none') {
            return [{ label: '', items: paginatedTeachers }];
        }
        const map = new Map<string, Teacher[]>();
        for (const t of filteredTeachers) {
            let key = 'Sin asignar';
            if (groupBy === 'level') {
                key = formatDisplayCase(t.educational_level?.name) || 'Sin nivel';
            } else if (groupBy === 'specialty') {
                key = t.specialty || 'Sin especialidad';
            } else if (groupBy === 'shift') {
                key = formatDisplayCase(t.shift?.name) || 'Sin turno';
            } else if (groupBy === 'siagie') {
                key = getSiagieLabel(t.siagie_status);
            }
            const existing = map.get(key) ?? [];
            existing.push(t);
            map.set(key, existing);
        }
        return [...map.entries()].map(([label, items]) => ({ label, items }));
    });

    // Footer summary stats (matching Σ row in reference)
    const summaryStats = $derived.by(() => {
        const list = filteredTeachers;
        const total = list.length;
        const withDni = list.filter(
            (t) => t.document_number && t.document_number.trim() !== '',
        ).length;
        const dniPct = total > 0 ? Math.round((withDni / total) * 100) : 0;

        let ini = 0;
        let pri = 0;
        let sec = 0;
        const areas = new Set<string>();
        let tutors = 0;
        const sections = new Set<string>();
        let overloads = 0;
        let totalHours = 0;
        let validated = 0;

        for (const t of list) {
            const lvlCode = (t.educational_level?.code ?? '').toUpperCase();
            if (lvlCode.includes('INI')) ini += 1;
            else if (lvlCode.includes('PRI')) pri += 1;
            else if (lvlCode.includes('SEC')) sec += 1;

            if (t.specialty) areas.add(t.specialty.trim().toLowerCase());
            if (t.tutor_classroom && t.tutor_classroom.trim() !== '') {
                tutors += 1;
            }
            for (const secTag of t.assigned_sections ?? []) {
                sections.add(`${lvlCode}-${secTag}`);
            }
            const hrs = t.weekly_hours ?? 0;
            const max = t.max_weekly_hours || 30;
            totalHours += hrs;
            if (hrs > max) overloads += 1;
            if (t.siagie_status === 'VALIDATED') validated += 1;
        }

        const avgHours = total > 0 ? (totalHours / total).toFixed(1) : '0.0';
        const validatedPct =
            total > 0 ? Math.round((validated / total) * 100) : 0;

        return {
            total,
            dniPct,
            ini,
            pri,
            sec,
            areasCount: areas.size,
            tutors,
            sectionsCount: sections.size,
            overloads,
            avgHours,
            validatedPct,
        };
    });

    const allVisibleSelected = $derived(
        paginatedTeachers.length > 0 &&
            paginatedTeachers.every((t) => selectedIds.has(t.id)),
    );

    function toggleSelectAll() {
        if (allVisibleSelected) {
            for (const t of paginatedTeachers) selectedIds.delete(t.id);
        } else {
            for (const t of paginatedTeachers) selectedIds.add(t.id);
        }
    }

    function toggleRowSelect(id: number) {
        if (selectedIds.has(id)) selectedIds.delete(id);
        else selectedIds.add(id);
    }

    function toggleFavorite(id: number) {
        if (favoriteIds.has(id)) favoriteIds.delete(id);
        else favoriteIds.add(id);
        persistFavorites();
    }

    // Visual helpers matching the reference image palette
    const AVATAR_PALETTE = [
        'bg-[#6f4a67] text-white',
        'bg-[#0f766e] text-white',
        'bg-[#b91c1c] text-white',
        'bg-[#7c5874] text-white',
        'bg-[#115e59] text-white',
        'bg-[#581c4f] text-white',
        'bg-[#065f46] text-white',
        'bg-[#e2e8f0] text-[#334155]',
        'bg-[#4dd0e1] text-[#083344]',
        'bg-[#6d4c5c] text-white',
        'bg-[#d1d5db] text-[#374151]',
        'bg-[#be123c] text-white',
    ];

    function getAvatarStyle(teacher: Teacher): string {
        return AVATAR_PALETTE[teacher.id % AVATAR_PALETTE.length];
    }

    function getInitials(teacher: Teacher): string {
        const first = (teacher.first_name?.trim()?.[0] ?? '').toUpperCase();
        const last = (teacher.last_name?.trim()?.[0] ?? '').toUpperCase();
        return `${first}${last}` || 'DO';
    }

    function getLevelPillClass(code?: string | null): string {
        const c = (code ?? '').toUpperCase();
        if (c.includes('INI')) {
            return 'border-[#99e9f2] bg-[#e3fafc] text-[#0b7285] dark:border-cyan-800 dark:bg-cyan-950/50 dark:text-cyan-300';
        }
        if (c.includes('PRI')) {
            return 'border-[#d0dce8] bg-[#f1f5f9] text-[#334155] dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-200';
        }
        return 'border-[#d4dbe8] bg-[#eef2f7] text-[#334155] dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-200';
    }

    function getSpecialtyPillClass(specialty?: string | null): string {
        const s = normalizeText(specialty ?? '');
        if (s.includes('matem') || s.includes('fisica') || s.includes('quim')) {
            return 'bg-[#fce7f3] text-[#831843] dark:bg-pink-950/50 dark:text-pink-200';
        }
        if (
            s.includes('comunic') ||
            s.includes('inicial') ||
            s.includes('psicomot')
        ) {
            return 'bg-[#cffafe] text-[#155e75] dark:bg-cyan-950/50 dark:text-cyan-200';
        }
        if (s.includes('educacion fisica') || s.includes('deport')) {
            return 'bg-[#ccfbf1] text-[#115e59] dark:bg-teal-950/50 dark:text-teal-200';
        }
        if (s.includes('social') || s.includes('arte')) {
            return 'bg-[#f3e8ff] text-[#6b21a8] dark:bg-purple-950/50 dark:text-purple-200';
        }
        if (s.includes('ingles')) {
            return 'bg-[#d1fae5] text-[#065f46] dark:bg-emerald-950/50 dark:text-emerald-200';
        }
        if (s.includes('comput') || s.includes('tic')) {
            return 'bg-[#e0f2fe] text-[#075985] dark:bg-sky-950/50 dark:text-sky-200';
        }
        return 'bg-[#eef2f7] text-[#334155] dark:bg-neutral-800 dark:text-neutral-200';
    }

    function getLoadMetrics(teacher: Teacher): {
        hours: number;
        max: number;
        pct: number;
        isOverload: boolean;
        barColor: string;
        pctColor: string;
    } {
        const hours = teacher.weekly_hours ?? 0;
        const max = teacher.max_weekly_hours || 30;
        const pct = max > 0 ? Math.round((hours / max) * 100) : 0;
        const isOverload = hours > max;

        if (isOverload) {
            return {
                hours,
                max,
                pct,
                isOverload: true,
                barColor: 'bg-[#b91c1c]',
                pctColor: 'text-[#b91c1c] dark:text-rose-400',
            };
        }
        if (pct >= 90) {
            return {
                hours,
                max,
                pct,
                isOverload: false,
                barColor: 'bg-[#0f766e]',
                pctColor: 'text-[#0f766e] dark:text-teal-400',
            };
        }
        if (pct >= 75) {
            return {
                hours,
                max,
                pct,
                isOverload: false,
                barColor: 'bg-[#714B67]',
                pctColor: 'text-[#495057] dark:text-neutral-300',
            };
        }
        return {
            hours,
            max,
            pct,
            isOverload: false,
            barColor: 'bg-[#9ca3af]',
            pctColor: 'text-[#6c757d] dark:text-neutral-400',
        };
    }

    function confirmDeleteTeacher() {
        if (!deletingTeacher) return;
        isDeleting = true;
        router.delete(
            toUrl(
                institutionalRoutes.teachers.destroy({
                    teacher: deletingTeacher.id,
                }),
            ),
            {
                preserveScroll: true,
                onSuccess: () => {
                    selectedIds.delete(deletingTeacher!.id);
                    deletingTeacher = null;
                },
                onFinish: () => {
                    isDeleting = false;
                },
            },
        );
    }

    function exportCsv() {
        const list =
            selectedIds.size > 0
                ? filteredTeachers.filter((t) => selectedIds.has(t.id))
                : filteredTeachers;
        const headers = [
            'Escalafón',
            'Docente',
            'Correo',
            'DNI',
            'Nivel Educativo',
            'Especialidad',
            'Tutoría Asignada',
            'Secciones',
            'Horas Semanales',
            'Tope Horas',
            'Turno',
            'SIAGIE / UGEL',
        ];
        const rows = list.map((t) => [
            t.code,
            `${t.title ? `${t.title} ` : ''}${t.first_name} ${t.last_name}`.trim(),
            t.email ?? '',
            t.document_number ?? '',
            formatDisplayCase(t.educational_level?.name),
            t.specialty ?? '',
            t.tutor_classroom ?? '',
            (t.assigned_sections ?? []).join(' '),
            t.weekly_hours,
            t.max_weekly_hours,
            (t.weekly_hours ?? 0) > (t.max_weekly_hours || 30)
                ? 'Completo'
                : formatDisplayCase(t.shift?.name),
            getSiagieLabel(t.siagie_status),
        ]);
        const csv = [headers, ...rows]
            .map((r) =>
                r
                    .map((cell) => `"${String(cell).replace(/"/g, '""')}"`)
                    .join(','),
            )
            .join('\n');
        const blob = new Blob(['\uFEFF' + csv], {
            type: 'text/csv;charset=utf-8;',
        });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `docentes_escalafon_${new Date().toISOString().slice(0, 10)}.csv`;
        link.click();
        URL.revokeObjectURL(url);
        showActionMenu = false;
    }

    function handleWindowKeydown(e: KeyboardEvent) {
        if (e.key === 'Escape') {
            showActionMenu = false;
            showAddFilterMenu = false;
            showGroupByMenu = false;
            if (deletingTeacher !== null) {
                deletingTeacher = null;
            }
        }
    }

    const groupByLabel = $derived.by(() => {
        if (groupBy === 'level') return 'Nivel Educativo';
        if (groupBy === 'specialty') return 'Especialidad';
        if (groupBy === 'shift') return 'Turno';
        if (groupBy === 'siagie') return 'SIAGIE / UGEL';
        return 'Nivel / Especialidad';
    });

    const statusChipLabel = $derived.by(() => {
        if (activeStatusChip === 'ACTIVE') return 'Activo';
        if (activeStatusChip === 'ON_LEAVE') return 'En Licencia';
        if (activeStatusChip === 'INACTIVE') return 'Inactivo';
        return '';
    });
</script>

<svelte:window onkeydown={handleWindowKeydown} />

<AppHead title="Gestión Académica - Docentes" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f4f6f9] uppercase text-[#1f2937] dark:bg-neutral-950 dark:text-neutral-100"
>
    <!-- Odoo 13 Enterprise Control Panel -->
    <div
        class="shrink-0 border-b border-[#dde1ea] bg-white px-4 py-2.5 md:px-5 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <!-- Row 1: Primary Actions | Unified Facet Search Bar | Pager + View Switcher -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <!-- Left: Primary Actions -->
            <div class="flex flex-wrap items-center gap-2">
                {#if canManage}
                    <Link
                        href={toUrl(institutionalRoutes.teachers.create())}
                        class="inline-flex items-center gap-1.5 rounded-[4px] bg-[#714B67] px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#5d3d54]"
                    >
                        <Plus class="h-3.5 w-3.5 stroke-[2.5]" />
                        <span>Crear</span>
                    </Link>
                {/if}

                <button
                    type="button"
                    onclick={exportCsv}
                    class="inline-flex items-center rounded-[4px] border border-[#d1d5db] bg-white px-3 py-1.5 text-xs font-medium text-[#374151] transition hover:bg-[#f8f9fb] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    Exportar
                </button>

                <!-- Acción Dropdown -->
                <div class="relative">
                    <button
                        type="button"
                        aria-expanded={showActionMenu}
                        onclick={() => (showActionMenu = !showActionMenu)}
                        class="inline-flex items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1.5 text-xs font-medium text-[#374151] transition hover:bg-[#f8f9fb] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <Settings class="h-3.5 w-3.5 text-[#6b7280]" />
                        <span>Acción</span>
                        <ChevronDown class="h-3 w-3 text-[#6b7280]" />
                    </button>

                    {#if showActionMenu}
                        <button
                            type="button"
                            tabindex="-1"
                            aria-label="Cerrar menú de acción"
                            onclick={() => (showActionMenu = false)}
                            class="fixed inset-0 z-20 cursor-default"
                        ></button>
                        <div
                            role="menu"
                            class="absolute left-0 z-30 mt-1 w-52 rounded-[4px] border border-[#d1d5db] bg-white py-1 text-xs shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            <button
                                type="button"
                                role="menuitem"
                                onclick={exportCsv}
                                class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-[#374151] hover:bg-[#f3f4f6] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                <FileSpreadsheet class="h-3.5 w-3.5 text-[#00A09D]" />
                                <span>
                                    {selectedIds.size > 0
                                        ? `Exportar seleccionados (${selectedIds.size})`
                                        : 'Exportar plantilla CSV'}
                                </span>
                            </button>
                            {#if selectedIds.size > 0}
                                <button
                                    type="button"
                                    role="menuitem"
                                    onclick={() => {
                                        selectedIds.clear();
                                        showActionMenu = false;
                                    }}
                                    class="block w-full px-3 py-1.5 text-left text-[#374151] hover:bg-[#f3f4f6] dark:text-neutral-200 dark:hover:bg-neutral-700"
                                >
                                    Limpiar selección ({selectedIds.size})
                                </button>
                            {/if}
                            <button
                                type="button"
                                role="menuitem"
                                onclick={() => {
                                    activeStatusChip = null;
                                    activeShiftIdChip = null;
                                    activeSiagieChip = null;
                                    quickFilter = 'all';
                                    selectedLevelId = null;
                                    onlyFavorites = false;
                                    searchQuery = '';
                                    showActionMenu = false;
                                }}
                                class="block w-full px-3 py-1.5 text-left text-[#374151] hover:bg-[#f3f4f6] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                Restablecer todos los filtros
                            </button>
                        </div>
                    {/if}
                </div>
            </div>

            <!-- Right: Odoo Search Bar with Removable Facet Chips + Pager + View Switcher -->
            <div class="flex flex-1 flex-wrap items-center justify-end gap-2.5">
                <!-- Unified Facet Search Bar -->
                <div
                    class="flex min-w-[260px] max-w-md flex-1 items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-[#f8f9fc] px-2.5 py-1 transition focus-within:border-[#714B67] focus-within:bg-white dark:border-neutral-700 dark:bg-neutral-800/80"
                >
                    <Search
                        aria-hidden="true"
                        class="h-3.5 w-3.5 shrink-0 text-[#6b7280]"
                    />

                    <!-- Removable Facet Chips -->
                    <div class="flex flex-wrap items-center gap-1">
                        {#if activeStatusChip}
                            <span
                                class="inline-flex items-center gap-1 rounded-[3px] bg-[#f5d0e6] px-1.5 py-0.5 text-[10.5px] font-semibold text-[#5b2147] dark:bg-purple-950/70 dark:text-purple-200"
                            >
                                <span>Estado: {statusChipLabel}</span>
                                <button
                                    type="button"
                                    onclick={() => {
                                        activeStatusChip = null;
                                        currentPage = 1;
                                    }}
                                    aria-label="Quitar filtro de estado"
                                    class="hover:text-[#111827] dark:hover:text-white"
                                >
                                    <X class="h-2.5 w-2.5" />
                                </button>
                            </span>
                        {/if}

                        {#if activeShiftIdChip !== null}
                            <span
                                class="inline-flex items-center gap-1 rounded-[3px] bg-[#99f6e4] px-1.5 py-0.5 text-[10.5px] font-semibold text-[#115e59] dark:bg-teal-950/70 dark:text-teal-200"
                            >
                                <span>
                                    Turno: {getShiftNameById(activeShiftIdChip)}
                                </span>
                                <button
                                    type="button"
                                    onclick={() => {
                                        activeShiftIdChip = null;
                                        currentPage = 1;
                                    }}
                                    aria-label="Quitar filtro de turno"
                                    class="hover:text-[#111827] dark:hover:text-white"
                                >
                                    <X class="h-2.5 w-2.5" />
                                </button>
                            </span>
                        {/if}

                        {#if activeSiagieChip}
                            <span
                                class="inline-flex items-center gap-1 rounded-[3px] bg-[#e0e7ff] px-1.5 py-0.5 text-[10.5px] font-semibold text-[#3730a3] dark:bg-indigo-950/70 dark:text-indigo-200"
                            >
                                <span>
                                    SIAGIE: {getSiagieLabel(activeSiagieChip)}
                                </span>
                                <button
                                    type="button"
                                    onclick={() => {
                                        activeSiagieChip = null;
                                        currentPage = 1;
                                    }}
                                    aria-label="Quitar filtro SIAGIE"
                                    class="hover:text-[#111827] dark:hover:text-white"
                                >
                                    <X class="h-2.5 w-2.5" />
                                </button>
                            </span>
                        {/if}
                    </div>

                    <input
                        type="search"
                        aria-label="Buscar docente, área o código"
                        placeholder="Buscar docente, área o código..."
                        bind:value={searchQuery}
                        oninput={() => (currentPage = 1)}
                        class="min-w-[110px] flex-1 bg-transparent py-0.5 text-xs text-[#111827] placeholder:text-[#9ca3af] focus:outline-none dark:text-white"
                    />

                    <button
                        type="button"
                        onclick={() => (showAddFilterMenu = !showAddFilterMenu)}
                        title="Opciones de filtro"
                        class="shrink-0 rounded-[2px] p-0.5 text-[#6b7280] hover:bg-[#e5e7eb] hover:text-[#111827] dark:hover:bg-neutral-700"
                    >
                        <SlidersHorizontal class="h-3.5 w-3.5" />
                    </button>
                </div>

                <!-- Pager -->
                <div
                    class="flex items-center gap-1.5 text-xs text-[#4b5563] dark:text-neutral-300"
                >
                    <span class="tabular-nums">
                        {rangeStart}-{rangeEnd} de {filteredTeachers.length}
                    </span>
                    <div
                        class="inline-flex overflow-hidden rounded-[4px] border border-[#d1d5db] bg-white dark:border-neutral-700 dark:bg-neutral-800"
                    >
                        <button
                            type="button"
                            onclick={() =>
                                (currentPage = Math.max(1, safePage - 1))}
                            disabled={safePage <= 1 || groupBy !== 'none'}
                            title="Página anterior"
                            class="p-1 text-[#4b5563] transition hover:bg-[#f3f4f6] disabled:opacity-35 dark:text-neutral-300"
                        >
                            <ChevronLeft class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            onclick={() =>
                                (currentPage = Math.min(
                                    totalPages,
                                    safePage + 1,
                                ))}
                            disabled={safePage >= totalPages ||
                                groupBy !== 'none'}
                            title="Página siguiente"
                            class="border-l border-[#d1d5db] p-1 text-[#4b5563] transition hover:bg-[#f3f4f6] disabled:opacity-35 dark:border-neutral-700 dark:text-neutral-300"
                        >
                            <ChevronRight class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <!-- 4-Icon View Switcher (Kanban, Lista, Carga, Resumen) -->
                <div
                    class="inline-flex overflow-hidden rounded-[4px] border border-[#d1d5db] bg-white dark:border-neutral-700 dark:bg-neutral-800"
                >
                    <button
                        type="button"
                        onclick={() => (viewMode = 'kanban')}
                        title="Vista Kanban"
                        aria-pressed={viewMode === 'kanban'}
                        class="p-1.5 transition {viewMode === 'kanban'
                            ? 'bg-[#714B67] text-white'
                            : 'text-[#4b5563] hover:bg-[#f3f4f6] dark:text-neutral-300'}"
                    >
                        <LayoutGrid class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        onclick={() => (viewMode = 'list')}
                        title="Vista Lista"
                        aria-pressed={viewMode === 'list'}
                        class="border-l border-[#d1d5db] p-1.5 transition dark:border-neutral-700 {viewMode ===
                        'list'
                            ? 'bg-[#714B67] text-white'
                            : 'text-[#4b5563] hover:bg-[#f3f4f6] dark:text-neutral-300'}"
                    >
                        <List class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        onclick={() => (viewMode = 'calendar')}
                        title="Distribución de Carga Lectiva"
                        aria-pressed={viewMode === 'calendar'}
                        class="border-l border-[#d1d5db] p-1.5 transition dark:border-neutral-700 {viewMode ===
                        'calendar'
                            ? 'bg-[#714B67] text-white'
                            : 'text-[#4b5563] hover:bg-[#f3f4f6] dark:text-neutral-300'}"
                    >
                        <Calendar class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        onclick={() => (viewMode = 'stats')}
                        title="Resumen por Nivel y Área"
                        aria-pressed={viewMode === 'stats'}
                        class="border-l border-[#d1d5db] p-1.5 transition dark:border-neutral-700 {viewMode ===
                        'stats'
                            ? 'bg-[#714B67] text-white'
                            : 'text-[#4b5563] hover:bg-[#f3f4f6] dark:text-neutral-300'}"
                    >
                        <BarChart3 class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Row 2: Quick Filters Bar + Group By + Favoritos -->
        <div
            class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-[#eef0f5] pt-2 text-xs dark:border-neutral-800"
        >
            <!-- Left: Filtros Pills -->
            <div class="flex flex-wrap items-center gap-1.5">
                <span
                    class="inline-flex items-center gap-1 text-[11.5px] font-medium text-[#6b7280] dark:text-neutral-400"
                >
                    <Filter class="h-3 w-3" />
                    <span>Filtros:</span>
                </span>

                <button
                    type="button"
                    onclick={() => {
                        quickFilter = 'all';
                        selectedLevelId = null;
                        currentPage = 1;
                    }}
                    class="rounded-full px-2.5 py-0.5 text-[11.5px] font-semibold transition {quickFilter ===
                    'all'
                        ? 'bg-[#714B67] text-white'
                        : 'border border-[#d1d5db] bg-white text-[#374151] hover:bg-[#f3f4f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200'}"
                >
                    Todos ({filterCounts.all})
                </button>

                {#each levels as lvl (lvl.id)}
                    <button
                        type="button"
                        onclick={() => {
                            quickFilter = 'level';
                            selectedLevelId = lvl.id;
                            currentPage = 1;
                        }}
                        class="rounded-full border px-2.5 py-0.5 text-[11.5px] font-medium transition {quickFilter ===
                            'level' && selectedLevelId === lvl.id
                            ? 'border-[#714B67] bg-[#f4edf2] font-semibold text-[#714B67] dark:border-purple-600 dark:bg-purple-950/50 dark:text-purple-200'
                            : 'border-[#d1d5db] bg-white text-[#374151] hover:bg-[#f3f4f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200'}"
                    >
                        {formatDisplayCase(lvl.name)} ({filterCounts.byLevel.get(
                            lvl.id,
                        ) ?? 0})
                    </button>
                {/each}

                <button
                    type="button"
                    onclick={() => {
                        quickFilter =
                            quickFilter === 'tutors' ? 'all' : 'tutors';
                        selectedLevelId = null;
                        currentPage = 1;
                    }}
                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11.5px] font-medium transition {quickFilter ===
                    'tutors'
                        ? 'border-[#00A09D] bg-[#e6f6f5] font-semibold text-[#007a78] dark:border-teal-700 dark:bg-teal-950/60 dark:text-teal-300'
                        : 'border-[#d1d5db] bg-white text-[#374151] hover:bg-[#f3f4f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200'}"
                >
                    <Star class="h-3 w-3" />
                    <span>Tutores ({filterCounts.tutors})</span>
                </button>

                <button
                    type="button"
                    onclick={() => {
                        quickFilter =
                            quickFilter === 'overload' ? 'all' : 'overload';
                        selectedLevelId = null;
                        currentPage = 1;
                    }}
                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11.5px] font-semibold transition {quickFilter ===
                    'overload'
                        ? 'border-[#b91c1c] bg-[#b91c1c] text-white'
                        : 'border-[#fca5a5] bg-[#fef2f2] text-[#b91c1c] hover:bg-[#fee2e2] dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-300'}"
                >
                    <AlertTriangle class="h-3 w-3" />
                    <span>Sobrecarga (&gt;30h) ({filterCounts.overload})</span>
                </button>

                <!-- + Añadir Filtro Dropdown -->
                <div class="relative">
                    <button
                        type="button"
                        onclick={() => (showAddFilterMenu = !showAddFilterMenu)}
                        class="px-2 py-0.5 text-[11.5px] font-medium text-[#4b5563] transition hover:text-[#714B67] dark:text-neutral-300"
                    >
                        + Añadir Filtro
                    </button>

                    {#if showAddFilterMenu}
                        <button
                            type="button"
                            tabindex="-1"
                            aria-label="Cerrar menú de filtros"
                            onclick={() => (showAddFilterMenu = false)}
                            class="fixed inset-0 z-20 cursor-default"
                        ></button>
                        <div
                            class="absolute left-0 z-30 mt-1 w-56 rounded-[4px] border border-[#d1d5db] bg-white py-1 text-xs shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            <div
                                class="px-3 py-1 text-[10px] font-bold uppercase text-[#9ca3af]"
                            >
                                Estado
                            </div>
                            {#each [['ACTIVE', 'Estado: Activo'], ['ON_LEAVE', 'Estado: En Licencia'], ['INACTIVE', 'Estado: Inactivo']] as [val, label] (val)}
                                <button
                                    type="button"
                                    onclick={() => {
                                        activeStatusChip =
                                            activeStatusChip === val
                                                ? null
                                                : (val as TeacherStatus);
                                        currentPage = 1;
                                        showAddFilterMenu = false;
                                    }}
                                    class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-[#f3f4f6] dark:hover:bg-neutral-700 {activeStatusChip ===
                                    val
                                        ? 'font-bold text-[#714B67] dark:text-purple-300'
                                        : 'text-[#374151] dark:text-neutral-200'}"
                                >
                                    <span>{label}</span>
                                    {#if activeStatusChip === val}
                                        <span>✓</span>
                                    {/if}
                                </button>
                            {/each}

                            <div
                                class="my-1 border-t border-[#eef0f5] dark:border-neutral-700"
                            ></div>
                            <div
                                class="px-3 py-1 text-[10px] font-bold uppercase text-[#9ca3af]"
                            >
                                Turno
                            </div>
                            {#each shifts as sh (sh.id)}
                                <button
                                    type="button"
                                    onclick={() => {
                                        activeShiftIdChip =
                                            activeShiftIdChip === sh.id
                                                ? null
                                                : sh.id;
                                        currentPage = 1;
                                        showAddFilterMenu = false;
                                    }}
                                    class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-[#f3f4f6] dark:hover:bg-neutral-700 {activeShiftIdChip ===
                                    sh.id
                                        ? 'font-bold text-[#007a78] dark:text-teal-300'
                                        : 'text-[#374151] dark:text-neutral-200'}"
                                >
                                    <span>
                                        Turno: {formatDisplayCase(sh.name)}
                                    </span>
                                    {#if activeShiftIdChip === sh.id}
                                        <span>✓</span>
                                    {/if}
                                </button>
                            {/each}

                            <div
                                class="my-1 border-t border-[#eef0f5] dark:border-neutral-700"
                            ></div>
                            <div
                                class="px-3 py-1 text-[10px] font-bold uppercase text-[#9ca3af]"
                            >
                                SIAGIE / UGEL
                            </div>
                            {#each [['VALIDATED', 'Validado'], ['SYNCING', 'En Sincronización'], ['PENDING', 'Pendiente']] as [val, label] (val)}
                                <button
                                    type="button"
                                    onclick={() => {
                                        activeSiagieChip =
                                            activeSiagieChip === val
                                                ? null
                                                : (val as TeacherSiagieStatus);
                                        currentPage = 1;
                                        showAddFilterMenu = false;
                                    }}
                                    class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-[#f3f4f6] dark:hover:bg-neutral-700 {activeSiagieChip ===
                                    val
                                        ? 'font-bold text-[#3730a3] dark:text-indigo-300'
                                        : 'text-[#374151] dark:text-neutral-200'}"
                                >
                                    <span>{label}</span>
                                    {#if activeSiagieChip === val}
                                        <span>✓</span>
                                    {/if}
                                </button>
                            {/each}
                        </div>
                    {/if}
                </div>
            </div>

            <!-- Right: Agrupar por + Favoritos -->
            <div class="flex items-center gap-2">
                <div class="relative">
                    <button
                        type="button"
                        onclick={() => (showGroupByMenu = !showGroupByMenu)}
                        class="inline-flex items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1 text-[11.5px] font-medium text-[#374151] transition hover:bg-[#f8f9fb] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <Layers class="h-3.5 w-3.5 text-[#6b7280]" />
                        <span>Agrupar por: {groupByLabel}</span>
                        <ChevronDown class="h-3 w-3 text-[#6b7280]" />
                    </button>

                    {#if showGroupByMenu}
                        <button
                            type="button"
                            tabindex="-1"
                            aria-label="Cerrar menú agrupar"
                            onclick={() => (showGroupByMenu = false)}
                            class="fixed inset-0 z-20 cursor-default"
                        ></button>
                        <div
                            class="absolute right-0 z-30 mt-1 w-48 rounded-[4px] border border-[#d1d5db] bg-white py-1 text-xs shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            {#each [['none', 'Sin agrupar'], ['level', 'Nivel Educativo'], ['specialty', 'Especialidad'], ['shift', 'Turno'], ['siagie', 'SIAGIE / UGEL']] as [val, label] (val)}
                                <button
                                    type="button"
                                    onclick={() => {
                                        groupBy = val as GroupByOption;
                                        showGroupByMenu = false;
                                    }}
                                    class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-[#f3f4f6] dark:hover:bg-neutral-700 {groupBy ===
                                    val
                                        ? 'font-bold text-[#714B67] dark:text-purple-300'
                                        : 'text-[#374151] dark:text-neutral-200'}"
                                >
                                    <span>{label}</span>
                                    {#if groupBy === val}
                                        <span>✓</span>
                                    {/if}
                                </button>
                            {/each}
                        </div>
                    {/if}
                </div>

                <button
                    type="button"
                    onclick={() => {
                        onlyFavorites = !onlyFavorites;
                        currentPage = 1;
                    }}
                    class="inline-flex items-center gap-1 rounded-[4px] border px-2.5 py-1 text-[11.5px] font-medium transition {onlyFavorites
                        ? 'border-amber-400 bg-amber-50 font-semibold text-amber-800 dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-300'
                        : 'border-[#d1d5db] bg-white text-[#374151] hover:bg-[#f8f9fb] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200'}"
                >
                    <Star
                        class="h-3.5 w-3.5 {onlyFavorites
                            ? 'fill-amber-400 text-amber-500'
                            : 'text-[#6b7280]'}"
                    />
                    <span>Favoritos</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Main Scrollable Viewport -->
    <div class="flex min-h-0 flex-1 flex-col overflow-hidden">
        {#if viewMode === 'list'}
            <!-- Odoo 13 List View with Scrollable Table + Pinned Σ Footer -->
            <div class="min-h-0 flex-1 overflow-auto bg-white dark:bg-neutral-900">
                <table
                    class="w-full min-w-[1120px] border-collapse text-left text-xs"
                >
                    <thead
                        class="sticky top-0 z-10 border-b border-[#dde1ec] bg-[#eef0f7] text-[11.5px] font-semibold text-[#374151] dark:border-neutral-800 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <tr>
                            <th scope="col" class="w-10 px-3 py-2.5 text-center">
                                <input
                                    type="checkbox"
                                    checked={allVisibleSelected}
                                    onchange={toggleSelectAll}
                                    aria-label="Seleccionar todos"
                                    class="h-3.5 w-3.5 rounded-[2px] border-[#cbd5e1] accent-[#714B67]"
                                />
                            </th>
                            <th scope="col" class="w-28 px-2.5 py-2.5">
                                Escalafón
                            </th>
                            <th
                                scope="col"
                                aria-sort={sortDirection}
                                class="min-w-[230px] px-2.5 py-2.5"
                            >
                                <button
                                    type="button"
                                    onclick={() =>
                                        (sortDirection =
                                            sortDirection === 'ascending'
                                                ? 'descending'
                                                : 'ascending')}
                                    class="inline-flex items-center gap-1 font-semibold hover:text-[#714B67]"
                                >
                                    <span>Docente</span>
                                    <span class="text-[#6b7280]">
                                        {sortDirection === 'ascending'
                                            ? '↑'
                                            : '↓'}
                                    </span>
                                </button>
                            </th>
                            <th scope="col" class="w-24 px-2.5 py-2.5">
                                DNI
                            </th>
                            <th scope="col" class="w-28 px-2.5 py-2.5">
                                Nivel Educativo
                            </th>
                            <th scope="col" class="w-36 px-2.5 py-2.5">
                                Especialidad / Área Curricular
                            </th>
                            <th scope="col" class="w-28 px-2.5 py-2.5">
                                Tutoría Asignada
                            </th>
                            <th scope="col" class="w-28 px-2.5 py-2.5">
                                Secciones
                            </th>
                            <th scope="col" class="w-40 px-2.5 py-2.5">
                                Carga Lectiva
                            </th>
                            <th scope="col" class="w-24 px-2.5 py-2.5">
                                Turno
                            </th>
                            <th scope="col" class="w-36 px-2.5 py-2.5">
                                SIAGIE / UGEL
                            </th>
                            <th
                                scope="col"
                                class="w-24 px-2.5 py-2.5 text-center"
                            >
                                Acciones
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
                                    <td colspan="12" class="px-4 py-2 text-xs">
                                        {group.label} ({group.items.length})
                                    </td>
                                </tr>
                            {/if}

                            {#each group.items as teacher (teacher.id)}
                                {@const load = getLoadMetrics(teacher)}
                                <tr
                                    class="group transition hover:bg-[#f7f9fc] dark:hover:bg-neutral-800/50"
                                >
                                    <!-- Checkbox -->
                                    <td class="px-3 py-2.5 text-center">
                                        <input
                                            type="checkbox"
                                            checked={selectedIds.has(
                                                teacher.id,
                                            )}
                                            onchange={() =>
                                                toggleRowSelect(teacher.id)}
                                            aria-label="Seleccionar {teacher.first_name} {teacher.last_name}"
                                            class="h-3.5 w-3.5 rounded-[2px] border-[#cbd5e1] accent-[#714B67]"
                                        />
                                    </td>

                                    <!-- Escalafón -->
                                    <td
                                        class="px-2.5 py-2.5 font-mono text-[11.5px] text-[#374151] dark:text-neutral-300"
                                    >
                                        {teacher.code}
                                    </td>

                                    <!-- Docente (Photo/Avatar + Name + Email) -->
                                    <td class="px-2.5 py-2.5">
                                        <div class="flex items-center gap-2.5">
                                            {#if teacher.photo_url && !failedPhotoIds.has(teacher.id)}
                                                <img
                                                    src={teacher.photo_url}
                                                    alt="{teacher.first_name} {teacher.last_name}"
                                                    onerror={() =>
                                                        failedPhotoIds.add(
                                                            teacher.id,
                                                        )}
                                                    class="h-8 w-8 shrink-0 rounded-full object-cover ring-1 ring-[#dde1ea] dark:ring-neutral-700"
                                                />
                                            {:else}
                                                <span
                                                    aria-hidden="true"
                                                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[10.5px] font-bold {getAvatarStyle(
                                                        teacher,
                                                    )}"
                                                >
                                                    {getInitials(teacher)}
                                                </span>
                                            {/if}
                                            <div class="min-w-0 flex-1">
                                                <div
                                                    class="flex items-center gap-1.5"
                                                >
                                                    {#if canManage}
                                                        <Link
                                                            href={toUrl(
                                                                institutionalRoutes.teachers.edit(
                                                                    {
                                                                        teacher:
                                                                            teacher.id,
                                                                    },
                                                                ),
                                                            )}
                                                            class="truncate text-left text-[12.5px] font-semibold uppercase text-[#111827] hover:text-[#714B67] dark:text-white dark:hover:text-purple-300"
                                                        >
                                                            {teacher.title
                                                                ? `${teacher.title} `
                                                                : ''}{teacher.first_name}
                                                            {teacher.last_name}
                                                        </Link>
                                                    {:else}
                                                        <span
                                                            class="truncate text-left text-[12.5px] font-semibold uppercase text-[#111827] dark:text-white"
                                                        >
                                                            {teacher.title
                                                                ? `${teacher.title} `
                                                                : ''}{teacher.first_name}
                                                            {teacher.last_name}
                                                        </span>
                                                    {/if}
                                                    <button
                                                        type="button"
                                                        onclick={() =>
                                                            toggleFavorite(
                                                                teacher.id,
                                                            )}
                                                        title="Marcar favorito"
                                                        class="opacity-0 transition group-hover:opacity-100 {favoriteIds.has(
                                                            teacher.id,
                                                        )
                                                            ? '!opacity-100'
                                                            : ''}"
                                                    >
                                                        <Star
                                                            class="h-3 w-3 {favoriteIds.has(
                                                                teacher.id,
                                                            )
                                                                ? 'fill-amber-400 text-amber-500'
                                                                : 'text-[#9ca3af]'}"
                                                        />
                                                    </button>
                                                </div>
                                                {#if teacher.email}
                                                    <div
                                                        class="truncate text-[11px] lowercase text-[#6b7280] dark:text-neutral-400"
                                                    >
                                                        {teacher.email}
                                                    </div>
                                                {/if}
                                            </div>
                                        </div>
                                    </td>

                                    <!-- DNI -->
                                    <td
                                        class="px-2.5 py-2.5 font-mono text-[11.5px] tabular-nums text-[#374151] dark:text-neutral-300"
                                    >
                                        {teacher.document_number ?? '—'}
                                    </td>

                                    <!-- Nivel Educativo -->
                                    <td class="px-2.5 py-2.5">
                                        {#if teacher.educational_level}
                                            <span
                                                class="inline-flex items-center rounded-[4px] border px-2 py-0.5 text-[11px] font-medium {getLevelPillClass(
                                                    teacher.educational_level
                                                        .code,
                                                )}"
                                            >
                                                {formatDisplayCase(
                                                    teacher.educational_level
                                                        .name,
                                                )}
                                            </span>
                                        {:else}
                                            <span class="text-[#9ca3af]">-</span>
                                        {/if}
                                    </td>

                                    <!-- Especialidad / Área Curricular -->
                                    <td class="px-2.5 py-2.5">
                                        {#if teacher.specialty}
                                            <span
                                                class="inline-flex items-center rounded-[4px] px-2 py-0.5 text-[11px] font-medium leading-snug {getSpecialtyPillClass(
                                                    teacher.specialty,
                                                )}"
                                            >
                                                {teacher.specialty}
                                            </span>
                                        {:else}
                                            <span class="text-[#9ca3af]">-</span>
                                        {/if}
                                    </td>

                                    <!-- Tutoría Asignada -->
                                    <td class="px-2.5 py-2.5">
                                        {#if teacher.tutor_classroom}
                                            <span
                                                class="inline-flex items-center gap-1 rounded-[5px] bg-[#8be9f5]/80 px-2 py-1 text-[11px] font-semibold leading-tight text-[#0c4a6e] dark:bg-cyan-900/60 dark:text-cyan-100"
                                            >
                                                <GraduationCap
                                                    class="h-3 w-3 shrink-0"
                                                />
                                                <span>
                                                    {teacher.tutor_classroom}
                                                </span>
                                            </span>
                                        {:else}
                                            <span class="text-[#9ca3af]">-</span>
                                        {/if}
                                    </td>

                                    <!-- Secciones -->
                                    <td class="px-2.5 py-2.5">
                                        {#if (teacher.assigned_sections ?? []).length > 0}
                                            <div class="flex flex-wrap gap-1">
                                                {#each teacher.assigned_sections ?? [] as sec, sIdx (`${teacher.id}-${sIdx}`)}
                                                    <span
                                                        class="inline-flex items-center rounded-[3px] border border-[#e2e8f0] bg-[#f8fafc] px-1.5 py-0.5 text-[10.5px] font-medium text-[#475569] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                                    >
                                                        {sec}
                                                    </span>
                                                {/each}
                                            </div>
                                        {:else}
                                            <span class="text-[#9ca3af]">-</span>
                                        {/if}
                                    </td>

                                    <!-- Carga Lectiva -->
                                    <td class="px-2.5 py-2.5">
                                        <div class="w-32">
                                            <div
                                                class="mb-1 flex items-center justify-between text-[11px] font-medium tabular-nums"
                                            >
                                                <span
                                                    class="inline-flex items-center gap-1 {load.isOverload
                                                        ? 'font-bold text-[#b91c1c] dark:text-rose-400'
                                                        : 'text-[#374151] dark:text-neutral-200'}"
                                                >
                                                    {#if load.isOverload}
                                                        <AlertTriangle
                                                            class="h-3 w-3"
                                                        />
                                                    {/if}
                                                    <span>
                                                        {load.hours} / {load.max}
                                                        hrs
                                                    </span>
                                                </span>
                                                <span
                                                    class="font-semibold {load.pctColor}"
                                                >
                                                    {load.pct}%
                                                </span>
                                            </div>
                                            <div
                                                class="h-1.5 w-full overflow-hidden rounded-full bg-[#e5e7eb] dark:bg-neutral-800"
                                            >
                                                <div
                                                    class="h-full rounded-full transition-all {load.barColor}"
                                                    style="width: {Math.min(
                                                        100,
                                                        load.pct,
                                                    )}%"
                                                ></div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Turno -->
                                    <td
                                        class="px-2.5 py-2.5 text-[11.5px] font-medium {load.isOverload
                                            ? 'text-[#b91c1c] dark:text-rose-400'
                                            : 'text-[#374151] dark:text-neutral-300'}"
                                    >
                                        {load.isOverload
                                            ? 'Completo'
                                            : formatDisplayCase(
                                                  teacher.shift?.name,
                                              )}
                                    </td>

                                    <!-- SIAGIE / UGEL -->
                                    <td class="px-2.5 py-2.5">
                                        {#if teacher.siagie_status === 'SYNCING'}
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full bg-[#eef0f7] px-2.5 py-0.5 text-[11px] font-medium text-[#4b5563] dark:bg-neutral-800 dark:text-neutral-300"
                                            >
                                                <span
                                                    class="h-1.5 w-1.5 rounded-full bg-[#6b7280]"
                                                ></span>
                                                <span>
                                                    En Sincronización
                                                </span>
                                            </span>
                                        {:else if teacher.siagie_status === 'PENDING'}
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full bg-[#fef3c7] px-2.5 py-0.5 text-[11px] font-semibold text-[#b45309] dark:bg-amber-950/60 dark:text-amber-300"
                                            >
                                                <span
                                                    class="h-1.5 w-1.5 rounded-full bg-[#f59e0b]"
                                                ></span>
                                                <span>Pendiente</span>
                                            </span>
                                        {:else}
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full bg-[#d1f5f0] px-2.5 py-0.5 text-[11px] font-semibold text-[#0f766e] dark:bg-teal-950/60 dark:text-teal-300"
                                            >
                                                <span
                                                    class="h-1.5 w-1.5 rounded-full bg-[#14b8a6]"
                                                ></span>
                                                <span>Validado</span>
                                            </span>
                                        {/if}
                                    </td>

                                    <!-- Acciones -->
                                    <td class="px-2.5 py-2.5 text-center">
                                        {#if canManage}
                                            <div
                                                class="inline-flex items-center justify-center gap-1"
                                            >
                                                <Link
                                                    href={toUrl(
                                                        institutionalRoutes.teachers.edit(
                                                            {
                                                                teacher:
                                                                    teacher.id,
                                                            },
                                                        ),
                                                    )}
                                                    title="Editar docente"
                                                    aria-label="Editar {teacher.first_name} {teacher.last_name}"
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-[4px] border border-[#e2e6f0] bg-white text-[#4b5563] transition hover:border-[#714B67] hover:bg-[#f4edf2] hover:text-[#714B67] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 dark:hover:border-purple-500 dark:hover:text-purple-300"
                                                >
                                                    <Pencil
                                                        class="h-3.5 w-3.5"
                                                    />
                                                </Link>
                                                <button
                                                    type="button"
                                                    onclick={() =>
                                                        (deletingTeacher =
                                                            teacher)}
                                                    title="Eliminar docente"
                                                    aria-label="Eliminar {teacher.first_name} {teacher.last_name}"
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-[4px] border border-[#e2e6f0] bg-white text-[#4b5563] transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 dark:hover:border-rose-800 dark:hover:bg-rose-950/40 dark:hover:text-rose-400"
                                                >
                                                    <Trash2
                                                        class="h-3.5 w-3.5"
                                                    />
                                                </button>
                                            </div>
                                        {:else}
                                            <span class="text-[#9ca3af]">—</span>
                                        {/if}
                                    </td>
                                </tr>
                            {:else}
                                <tr>
                                    <td
                                        colspan="12"
                                        class="px-6 py-12 text-center text-xs text-[#6b7280]"
                                    >
                                        No se encontraron docentes con los
                                        filtros seleccionados.
                                    </td>
                                </tr>
                            {/each}
                        {/each}
                    </tbody>
                </table>
            </div>

            <!-- Pinned Σ Summary Footer Bar (exact match to reference image) -->
            <div
                class="shrink-0 overflow-x-auto border-t border-[#d8dce8] bg-[#eef0f7] px-3 py-2 text-[11.5px] text-[#374151] dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300"
            >
                <div
                    class="flex min-w-[1080px] items-center justify-between gap-4"
                >
                    <div class="flex items-center gap-4">
                        <span class="font-bold text-[#4b5563]">Σ</span>
                        <strong class="text-[#111827] dark:text-white">
                            {summaryStats.total} Totales
                        </strong>
                        <span class="text-[#6b7280]">
                            Plantilla Docente Activa
                        </span>
                    </div>

                    <div class="flex items-center gap-5">
                        <span class="text-[#6b7280]">
                            {summaryStats.dniPct}% Reg.
                        </span>
                        <span class="font-semibold text-[#111827] dark:text-white">
                            Inicial ({summaryStats.ini}), Prim ({summaryStats.pri}),
                            Sec ({summaryStats.sec})
                        </span>
                        <span class="text-[#4b5563] dark:text-neutral-300">
                            {summaryStats.areasCount} Áreas Curriculares
                        </span>
                        <span class="font-semibold text-[#111827] dark:text-white">
                            {summaryStats.tutors} Tutores Asignados
                        </span>
                        <span class="text-[#4b5563] dark:text-neutral-300">
                            {summaryStats.sectionsCount} Secciones cubiertas
                        </span>
                        <span
                            class="font-semibold {summaryStats.overloads > 0
                                ? 'text-[#b91c1c] dark:text-rose-400'
                                : 'text-[#0f766e]'}"
                        >
                            {summaryStats.overloads} Sobrecargas
                            <span class="font-normal text-[#4b5563] dark:text-neutral-400">
                                | Prom: {summaryStats.avgHours} hrs
                            </span>
                        </span>
                        <span class="text-[#4b5563] dark:text-neutral-300">
                            Turno Regular
                        </span>
                        <span class="font-semibold text-[#0f766e] dark:text-teal-400">
                            {summaryStats.validatedPct}% Homologado
                        </span>
                    </div>
                </div>
            </div>
        {:else if viewMode === 'kanban'}
            <!-- Kanban Employee Cards View -->
            <div class="min-h-0 flex-1 overflow-auto p-4">
                <div
                    class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
                >
                    {#each paginatedTeachers as teacher (teacher.id)}
                        {@const load = getLoadMetrics(teacher)}
                        <div
                            class="flex flex-col justify-between rounded-[6px] border border-[#dde1ea] bg-white p-3.5 shadow-2xs transition hover:border-[#714B67]/50 dark:border-neutral-800 dark:bg-neutral-900"
                        >
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex min-w-0 items-center gap-2.5">
                                        {#if teacher.photo_url && !failedPhotoIds.has(teacher.id)}
                                            <img
                                                src={teacher.photo_url}
                                                alt="{teacher.first_name} {teacher.last_name}"
                                                onerror={() =>
                                                    failedPhotoIds.add(
                                                        teacher.id,
                                                    )}
                                                class="h-10 w-10 shrink-0 rounded-full object-cover ring-1 ring-[#dde1ea] dark:ring-neutral-700"
                                            />
                                        {:else}
                                            <span
                                                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-xs font-bold {getAvatarStyle(
                                                    teacher,
                                                )}"
                                            >
                                                {getInitials(teacher)}
                                            </span>
                                        {/if}
                                        <div class="min-w-0">
                                            {#if canManage}
                                                <Link
                                                    href={toUrl(
                                                        institutionalRoutes.teachers.edit(
                                                            {
                                                                teacher:
                                                                    teacher.id,
                                                            },
                                                        ),
                                                    )}
                                                    class="block truncate text-left text-xs font-bold uppercase text-[#111827] hover:text-[#714B67] dark:text-white"
                                                >
                                                    {teacher.title
                                                        ? `${teacher.title} `
                                                        : ''}{teacher.first_name}
                                                    {teacher.last_name}
                                                </Link>
                                            {:else}
                                                <span
                                                    class="block truncate text-left text-xs font-bold uppercase text-[#111827] dark:text-white"
                                                >
                                                    {teacher.title
                                                        ? `${teacher.title} `
                                                        : ''}{teacher.first_name}
                                                    {teacher.last_name}
                                                </span>
                                            {/if}
                                            <p
                                                class="truncate text-[11px] lowercase text-[#6b7280]"
                                            >
                                                {teacher.email ?? teacher.code}
                                            </p>
                                        </div>
                                    </div>

                                    <span
                                        class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold {teacher.siagie_status ===
                                        'SYNCING'
                                            ? 'bg-[#eef0f7] text-[#4b5563]'
                                            : teacher.siagie_status ===
                                                'PENDING'
                                              ? 'bg-[#fef3c7] text-[#b45309]'
                                              : 'bg-[#d1f5f0] text-[#0f766e]'}"
                                    >
                                        {getSiagieLabel(teacher.siagie_status)}
                                    </span>
                                </div>

                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    {#if teacher.educational_level}
                                        <span
                                            class="rounded-[4px] border px-2 py-0.5 text-[10.5px] font-medium {getLevelPillClass(
                                                teacher.educational_level.code,
                                            )}"
                                        >
                                            {formatDisplayCase(
                                                teacher.educational_level.name,
                                            )}
                                        </span>
                                    {/if}
                                    {#if teacher.specialty}
                                        <span
                                            class="rounded-[4px] px-2 py-0.5 text-[10.5px] font-medium {getSpecialtyPillClass(
                                                teacher.specialty,
                                            )}"
                                        >
                                            {teacher.specialty}
                                        </span>
                                    {/if}
                                    {#if teacher.tutor_classroom}
                                        <span
                                            class="inline-flex items-center gap-1 rounded-[4px] bg-[#8be9f5]/80 px-2 py-0.5 text-[10.5px] font-semibold text-[#0c4a6e]"
                                        >
                                            <GraduationCap class="h-3 w-3" />
                                            <span>{teacher.tutor_classroom}</span>
                                        </span>
                                    {/if}
                                </div>

                                <div class="mt-3">
                                    <div
                                        class="mb-1 flex items-center justify-between text-[11px]"
                                    >
                                        <span
                                            class={load.isOverload
                                                ? 'font-bold text-[#b91c1c]'
                                                : 'text-[#4b5563]'}
                                        >
                                            {load.hours} / {load.max} hrs
                                        </span>
                                        <span class="font-semibold {load.pctColor}">
                                            {load.pct}%
                                        </span>
                                    </div>
                                    <div
                                        class="h-1.5 w-full overflow-hidden rounded-full bg-[#e5e7eb]"
                                    >
                                        <div
                                            class="h-full rounded-full {load.barColor}"
                                            style="width: {Math.min(100, load.pct)}%"
                                        ></div>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="mt-3 flex items-center justify-between border-t border-[#eef0f5] pt-2 text-[11px] text-[#6b7280] dark:border-neutral-800"
                            >
                                <span class="font-mono">{teacher.code}</span>
                                {#if canManage}
                                    <div class="flex items-center gap-1">
                                        <Link
                                            href={toUrl(
                                                institutionalRoutes.teachers.edit(
                                                    { teacher: teacher.id },
                                                ),
                                            )}
                                            title="Editar docente"
                                            class="rounded p-1 hover:bg-[#f3f4f6] hover:text-[#714B67]"
                                        >
                                            <Pencil class="h-3.5 w-3.5" />
                                        </Link>
                                        <button
                                            type="button"
                                            onclick={() =>
                                                (deletingTeacher = teacher)}
                                            class="rounded p-1 hover:bg-rose-50 hover:text-rose-600"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                {/if}
                            </div>
                        </div>
                    {/each}
                </div>
            </div>
        {:else}
            <!-- Carga / Resumen View -->
            <div class="min-h-0 flex-1 overflow-auto p-5">
                <div class="mx-auto max-w-5xl space-y-4">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div
                            class="rounded-[6px] border border-[#dde1ea] bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900"
                        >
                            <div class="text-xs text-[#6b7280]">
                                Plantilla Activa
                            </div>
                            <div
                                class="mt-1 text-2xl font-bold text-[#714B67] dark:text-purple-300"
                            >
                                {summaryStats.total}
                            </div>
                        </div>
                        <div
                            class="rounded-[6px] border border-[#dde1ea] bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900"
                        >
                            <div class="text-xs text-[#6b7280]">
                                Tutores Asignados
                            </div>
                            <div
                                class="mt-1 text-2xl font-bold text-[#0f766e] dark:text-teal-400"
                            >
                                {summaryStats.tutors}
                            </div>
                        </div>
                        <div
                            class="rounded-[6px] border border-[#dde1ea] bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900"
                        >
                            <div class="text-xs text-[#6b7280]">
                                Promedio Carga Lectiva
                            </div>
                            <div
                                class="mt-1 text-2xl font-bold text-[#111827] dark:text-white"
                            >
                                {summaryStats.avgHours} hrs
                            </div>
                        </div>
                        <div
                            class="rounded-[6px] border border-[#dde1ea] bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900"
                        >
                            <div class="text-xs text-[#6b7280]">
                                Sobrecargas (&gt;30h)
                            </div>
                            <div
                                class="mt-1 text-2xl font-bold text-[#b91c1c] dark:text-rose-400"
                            >
                                {summaryStats.overloads}
                            </div>
                        </div>
                    </div>

                    <div
                        class="rounded-[6px] border border-[#dde1ea] bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900"
                    >
                        <h2
                            class="mb-3 text-xs font-bold uppercase tracking-wide text-[#4b5563]"
                        >
                            Carga Lectiva por Docente
                        </h2>
                        <div class="space-y-2.5">
                            {#each filteredTeachers as teacher (teacher.id)}
                                {@const load = getLoadMetrics(teacher)}
                                <div
                                    class="grid grid-cols-12 items-center gap-3 text-xs"
                                >
                                    <div class="col-span-4 truncate font-medium">
                                        {teacher.title
                                            ? `${teacher.title} `
                                            : ''}{teacher.first_name}
                                        {teacher.last_name}
                                    </div>
                                    <div class="col-span-3 truncate text-[#6b7280]">
                                        {teacher.specialty ?? '—'}
                                    </div>
                                    <div class="col-span-3">
                                        <div
                                            class="h-2 w-full overflow-hidden rounded-full bg-[#e5e7eb]"
                                        >
                                            <div
                                                class="h-full rounded-full {load.barColor}"
                                                style="width: {Math.min(
                                                    100,
                                                    load.pct,
                                                )}%"
                                            ></div>
                                        </div>
                                    </div>
                                    <div
                                        class="col-span-2 text-right font-mono font-semibold {load.pctColor}"
                                    >
                                        {load.hours}/{load.max}h ({load.pct}%)
                                    </div>
                                </div>
                            {/each}
                        </div>
                    </div>
                </div>
            </div>
        {/if}
    </div>
</div>

<!-- Delete Confirmation Modal -->
{#if deletingTeacher}
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-[1px]"
        role="presentation"
        onclick={(e) => {
            if (e.target === e.currentTarget) deletingTeacher = null;
        }}
    >
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-teacher-title"
            class="w-full max-w-md overflow-hidden rounded-[6px] border border-[#d1d5db] bg-white shadow-xl dark:border-neutral-700 dark:bg-neutral-900"
        >
            <div
                class="border-b border-[#e5e7eb] bg-[#f8f9fc] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-800/80"
            >
                <h2
                    id="delete-teacher-title"
                    class="text-sm font-bold text-[#111827] dark:text-white"
                >
                    Confirmar eliminación
                </h2>
            </div>
            <div class="p-5 text-xs text-[#4b5563] dark:text-neutral-300">
                ¿Desea eliminar al docente
                <strong class="text-[#111827] dark:text-white">
                    {deletingTeacher.title ? `${deletingTeacher.title} ` : ''}{deletingTeacher.first_name}
                    {deletingTeacher.last_name}
                </strong>
                ({deletingTeacher.code})?
            </div>
            <div
                class="flex items-center justify-end gap-2 border-t border-[#e5e7eb] bg-[#f8f9fc] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-800/80"
            >
                <button
                    type="button"
                    onclick={() => (deletingTeacher = null)}
                    class="rounded-[4px] border border-[#d1d5db] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#374151] hover:bg-[#f3f4f6]"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={isDeleting}
                    onclick={confirmDeleteTeacher}
                    class="rounded-[4px] bg-[#b91c1c] px-4 py-1.5 text-xs font-semibold text-white hover:bg-rose-800 disabled:opacity-60"
                >
                    {isDeleting ? 'Eliminando...' : 'Eliminar'}
                </button>
            </div>
        </div>
    </div>
{/if}
