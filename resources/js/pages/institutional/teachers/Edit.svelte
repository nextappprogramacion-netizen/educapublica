<script module lang="ts">
    import institutionalRoutes from '@/routes/institutional';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión Institucional',
                href: institutionalRoutes.teachers.index(),
            },
        ],
    };
</script>

<script lang="ts">
    import AppHead from '@/components/AppHead.svelte';
    import TeacherForm from '@/components/institutional/TeacherForm.svelte';
    import type {
        EducationalLevel,
        SchoolShift,
        Teacher,
    } from '@/types/institutional';

    let {
        teacher,
        levels = [],
        shifts = [],
        classrooms = [],
        occupiedTutorClassrooms = {},
        institutionName = 'Santa María de la Paz',
        institutionModularCode = '0384912',
        currentYearName = '2026',
        suggestedCode = 'ESC-2026-XXXXX',
    }: {
        teacher: Teacher;
        levels: EducationalLevel[];
        shifts: SchoolShift[];
        classrooms?: Array<{
            id: number;
            educational_level_id: number;
            school_shift_id?: number | null;
            grade: string;
            section: string;
            code?: string | null;
            description?: string | null;
            capacity?: number | null;
            educational_level?: { id: number; name: string; code: string } | null;
            shift?: { id: number; name: string } | null;
        }>;
        occupiedTutorClassrooms?: Record<
            number,
            { teacher_id: number; teacher_name: string }
        >;
        institutionName?: string;
        institutionModularCode?: string;
        currentYearName?: string;
        suggestedCode?: string;
    } = $props();
</script>

<AppHead title={`Gestión Académica - Editar ${teacher.full_name ?? teacher.code}`} />

{#key teacher.id}
    <TeacherForm
        mode="edit"
        {teacher}
        {levels}
        {shifts}
        {classrooms}
        {occupiedTutorClassrooms}
        {institutionName}
        {institutionModularCode}
        {currentYearName}
        {suggestedCode}
    />
{/key}
