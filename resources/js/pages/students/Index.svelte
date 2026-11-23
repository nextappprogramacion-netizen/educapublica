<script module lang="ts">
    import students from '@/routes/students';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión de Alumnos',
                href: students.index(),
            },
        ],
    };
</script>

<script lang="ts">
    import AppHead from '@/components/AppHead.svelte';
</script>

<AppHead title="Gestión de Alumnos" />

<div class="flex h-full flex-1 flex-col gap-4 overflow-x-hidden rounded-xl p-4">
    <div
        class="relative min-h-[300px] flex-1 rounded-xl border border-sidebar-border/70 p-6 md:min-h-min dark:border-sidebar-border"
    >
        <!-- Vista en blanco: Gestión de Alumnos -->
    </div>
</div>
