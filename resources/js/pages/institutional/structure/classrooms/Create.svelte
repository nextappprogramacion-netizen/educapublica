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
    import AppHead from '@/components/AppHead.svelte';
    import ClassroomForm, {
        type ClassroomInitialDefaults,
    } from '@/components/institutional/ClassroomForm.svelte';
    import type {
        AvailableClassroomStudent,
        EducationalLevel,
        Grade,
        SchoolShift,
    } from '@/types/institutional';

    let {
        hierarchy = [],
        levels = [],
        grades = [],
        shifts = [],
        allShifts = [],
        currentSchoolYear = null,
        institutionTolerances = {
            entry_tolerance_minutes: 10,
            early_exit_tolerance_minutes: 15,
        },
        availableStudents = [],
        initialDefaults = {},
    }: {
        hierarchy: EducationalLevel[];
        levels: EducationalLevel[];
        grades: Grade[];
        shifts: SchoolShift[];
        allShifts?: SchoolShift[];
        currentSchoolYear?: {
            id: number;
            name: string;
            status: string;
        } | null;
        institutionTolerances?: {
            entry_tolerance_minutes: number;
            early_exit_tolerance_minutes: number;
        };
        availableStudents?: AvailableClassroomStudent[];
        initialDefaults?: ClassroomInitialDefaults;
    } = $props();
</script>

<AppHead title="Niveles y Grados - Crear Sección & Aula" />

{#key JSON.stringify(initialDefaults)}
    <ClassroomForm
        mode="create"
        {hierarchy}
        {levels}
        {grades}
        {shifts}
        {allShifts}
        {currentSchoolYear}
        {institutionTolerances}
        {availableStudents}
        {initialDefaults}
    />
{/key}
