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
    import ClassroomForm from '@/components/institutional/ClassroomForm.svelte';
    import type {
        AvailableClassroomStudent,
        Classroom,
        ClassroomEnrolledStudent,
        EducationalLevel,
        Grade,
        SchoolShift,
    } from '@/types/institutional';

    let {
        classroom,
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
        classroomStudents = [],
        availableStudents = [],
    }: {
        classroom: Classroom;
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
        classroomStudents?: ClassroomEnrolledStudent[];
        availableStudents?: AvailableClassroomStudent[];
    } = $props();
</script>

<AppHead title={`Niveles y Grados - Editar ${classroom.grade} "${classroom.section}"`} />

{#key classroom.id}
    <ClassroomForm
        mode="edit"
        {classroom}
        {hierarchy}
        {levels}
        {grades}
        {shifts}
        {allShifts}
        {currentSchoolYear}
        {institutionTolerances}
        {classroomStudents}
        {availableStudents}
    />
{/key}
