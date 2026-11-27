<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import Filter from '@lucide/svelte/icons/filter';
    import RotateCcw from '@lucide/svelte/icons/rotate-ccw';
    import Search from '@lucide/svelte/icons/search';
    import type { StudentFormData } from '@/types';

    let {
        filters = {},
        formData,
        onFilter,
        onReset,
    }: {
        filters: Record<string, any>;
        formData: StudentFormData;
        onFilter: (newFilters: Record<string, any>) => void;
        onReset: () => void;
    } = $props();

    let search = $state(filters.search || '');
    let selectedLevelId = $state(filters.educational_level_id ? String(filters.educational_level_id) : '');
    let selectedClassroomId = $state(filters.classroom_id ? String(filters.classroom_id) : '');
    let selectedYearId = $state(filters.school_year_id ? String(filters.school_year_id) : (formData.active_year ? String(formData.active_year.id) : ''));
    let selectedStatus = $state(filters.status || '');

    // Classrooms filtered by selected level
    const availableClassrooms = $derived(() => {
        if (!selectedLevelId) {
            return formData.educational_levels.flatMap((lvl) => lvl.classrooms || []);
        }
        const lvl = formData.educational_levels.find((l) => String(l.id) === selectedLevelId);
        return lvl?.classrooms || [];
    });

    function applyFilters() {
        onFilter({
            search: search.trim() || undefined,
            educational_level_id: selectedLevelId || undefined,
            classroom_id: selectedClassroomId || undefined,
            school_year_id: selectedYearId || undefined,
            status: selectedStatus || undefined,
        });
    }

    function handleKeyDown(e: KeyboardEvent) {
        if (e.key === 'Enter') {
            applyFilters();
        }
    }

    function reset() {
        search = '';
        selectedLevelId = '';
        selectedClassroomId = '';
        selectedYearId = formData.active_year ? String(formData.active_year.id) : '';
        selectedStatus = '';
        onReset();
    }
</script>

<div class="rounded-xl border border-neutral-200/80 bg-white p-4 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6 items-end">
        <!-- Search bar -->
        <div class="lg:col-span-2">
            <label for="filter-search" class="block text-xs font-semibold text-neutral-600 mb-1.5 dark:text-neutral-300">
                Búsqueda general
            </label>
            <div class="relative">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-neutral-400" />
                <input
                    id="filter-search"
                    type="text"
                    bind:value={search}
                    oninput={(e) => (search = e.currentTarget.value.toUpperCase())}
                    onkeydown={handleKeyDown}
                    placeholder="BUSCAR POR NOMBRE, CÓDIGO O DNI..."
                    class="h-9 w-full rounded-lg border border-neutral-300 bg-white pl-9 pr-3 text-xs placeholder-neutral-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-100 uppercase"
                />
            </div>
        </div>

        <!-- Educational Level -->
        <div>
            <label for="filter-level" class="block text-xs font-semibold text-neutral-600 mb-1.5 dark:text-neutral-300">
                Nivel Educativo
            </label>
            <select
                id="filter-level"
                bind:value={selectedLevelId}
                onchange={() => {
                    selectedClassroomId = '';
                    applyFilters();
                }}
                class="h-9 w-full rounded-lg border border-neutral-300 bg-white px-2.5 text-xs text-neutral-700 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-200 uppercase"
            >
                <option value="">TODOS LOS NIVELES</option>
                {#each formData.educational_levels as level (level.id)}
                    <option value={String(level.id)}>{level.name.toUpperCase()}</option>
                {/each}
            </select>
        </div>

        <!-- Classroom -->
        <div>
            <label for="filter-classroom" class="block text-xs font-semibold text-neutral-600 mb-1.5 dark:text-neutral-300">
                Aula / Grado
            </label>
            <select
                id="filter-classroom"
                bind:value={selectedClassroomId}
                onchange={applyFilters}
                class="h-9 w-full rounded-lg border border-neutral-300 bg-white px-2.5 text-xs text-neutral-700 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-200 uppercase"
            >
                <option value="">TODAS LAS AULAS</option>
                {#each availableClassrooms() as classroom (classroom.id)}
                    <option value={String(classroom.id)}>
                        {classroom.grade.toUpperCase()} - SEC. {classroom.section.toUpperCase()}
                    </option>
                {/each}
            </select>
        </div>

        <!-- School Year -->
        <div>
            <label for="filter-year" class="block text-xs font-semibold text-neutral-600 mb-1.5 dark:text-neutral-300">
                Año Escolar
            </label>
            <select
                id="filter-year"
                bind:value={selectedYearId}
                onchange={applyFilters}
                class="h-9 w-full rounded-lg border border-neutral-300 bg-white px-2.5 text-xs text-neutral-700 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-200 uppercase"
            >
                <option value="">TODOS LOS AÑOS</option>
                {#each formData.school_years as year (year.id)}
                    <option value={String(year.id)}>
                        {year.name.toUpperCase()} {year.is_active ? '(VIGENTE)' : ''}
                    </option>
                {/each}
            </select>
        </div>

        <!-- Status & Actions -->
        <div>
            <label for="filter-status" class="block text-xs font-semibold text-neutral-600 mb-1.5 dark:text-neutral-300">
                Estado
            </label>
            <div class="flex items-center gap-2">
                <select
                    id="filter-status"
                    bind:value={selectedStatus}
                    onchange={applyFilters}
                    class="h-9 flex-1 rounded-lg border border-neutral-300 bg-white px-2.5 text-xs text-neutral-700 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-200 uppercase"
                >
                    <option value="">TODOS</option>
                    <option value="ACTIVE">ACTIVOS</option>
                    <option value="INACTIVE">INACTIVOS</option>
                    <option value="WITHDRAWN">RETIRADOS</option>
                </select>

                <button
                    type="button"
                    onclick={reset}
                    title="Limpiar filtros"
                    class="flex h-9 size-9 items-center justify-center rounded-lg border border-neutral-300 bg-neutral-50 text-neutral-600 hover:bg-neutral-100 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 dark:hover:bg-neutral-700"
                >
                    <RotateCcw class="size-3.5" />
                </button>
            </div>
        </div>
    </div>
</div>
