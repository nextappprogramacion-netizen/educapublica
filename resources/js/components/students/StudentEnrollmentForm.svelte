<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import type { Student, StudentFormData } from '@/types';

    let {
        student,
        formData,
        errors = {},
        isSubmitting = false,
        onSubmit,
    }: {
        student: Student;
        formData: StudentFormData;
        errors?: Record<string, string>;
        isSubmitting?: boolean;
        onSubmit: (data: { classroom_id: number; school_year_id: number; enrolled_at: string }) => void;
    } = $props();

    let selectedYearId = $state(
        formData.active_year ? String(formData.active_year.id) : (formData.school_years[0] ? String(formData.school_years[0].id) : '')
    );
    let selectedLevelId = $state('');
    let selectedClassroomId = $state('');
    let enrolledAt = $state(new Date().toISOString().slice(0, 10));

    const availableClassrooms = $derived(() => {
        if (!selectedLevelId) return [];
        const lvl = formData.educational_levels.find((l) => String(l.id) === selectedLevelId);
        return lvl?.classrooms || [];
    });

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (!selectedClassroomId || !selectedYearId) return;

        onSubmit({
            classroom_id: Number(selectedClassroomId),
            school_year_id: Number(selectedYearId),
            enrolled_at: enrolledAt,
        });
    }
</script>

<form onsubmit={handleSubmit} class="space-y-4">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- School Year -->
        <div>
            <label for="enroll-year" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                Año Escolar
            </label>
            <select
                id="enroll-year"
                bind:value={selectedYearId}
                required
                class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
            >
                {#each formData.school_years as year (year.id)}
                    <option value={String(year.id)}>
                        {year.name.toUpperCase()} {year.is_active ? '(ACTIVO)' : ''}
                    </option>
                {/each}
            </select>
        </div>

        <!-- Educational Level -->
        <div>
            <label for="enroll-level" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                Nivel Educativo
            </label>
            <select
                id="enroll-level"
                bind:value={selectedLevelId}
                onchange={() => (selectedClassroomId = '')}
                required
                class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
            >
                <option value="">SELECCIONE NIVEL...</option>
                {#each formData.educational_levels as level (level.id)}
                    <option value={String(level.id)}>{level.name.toUpperCase()}</option>
                {/each}
            </select>
        </div>

        <!-- Classroom -->
        <div>
            <label for="enroll-classroom" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                Aula / Grado y Sección
            </label>
            <select
                id="enroll-classroom"
                bind:value={selectedClassroomId}
                disabled={!selectedLevelId}
                required
                class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 disabled:opacity-50 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
            >
                <option value="">SELECCIONE AULA...</option>
                {#each availableClassrooms() as c (c.id)}
                    <option value={String(c.id)}>
                        {c.grade.toUpperCase()} - SECCIÓN {c.section.toUpperCase()}
                    </option>
                {/each}
            </select>
            {#if errors.classroom_id}
                <p class="mt-1 text-xs text-rose-500">{errors.classroom_id}</p>
            {/if}
        </div>

        <!-- Enrollment Date -->
        <div>
            <label for="enroll-date" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                Fecha de Asignación
            </label>
            <input
                id="enroll-date"
                type="date"
                bind:value={enrolledAt}
                required
                class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
            />
        </div>
    </div>

    <div class="flex justify-end pt-1">
        <button
            type="submit"
            disabled={isSubmitting || !selectedClassroomId}
            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-indigo-700 disabled:opacity-50 cursor-pointer"
        >
            <GraduationCap class="size-4" />
            {isSubmitting ? 'Asignando...' : 'Guardar Asignación Escolar'}
        </button>
    </div>
</form>
