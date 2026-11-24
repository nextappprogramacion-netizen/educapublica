<script lang="ts">
    import Clock from '@lucide/svelte/icons/clock';
    import LogIn from '@lucide/svelte/icons/log-in';
    import LogOut from '@lucide/svelte/icons/log-out';
    import Users from '@lucide/svelte/icons/users';
    import type { AttendanceMetrics } from '@/types/attendance';

    let {
        metrics = {
            total_inside: 0,
            entries_today: 0,
            exits_today: 0,
            total_scans_today: 0,
        },
    }: {
        metrics: AttendanceMetrics;
    } = $props();
</script>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <!-- Alumnos en Sede Ahora -->
    <div class="relative overflow-hidden rounded-xl border border-neutral-200 bg-white p-4 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                Alumnos en Sede
            </span>
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400">
                <Users class="h-4 w-4" />
            </div>
        </div>
        <p class="mt-2 text-2xl font-black text-neutral-900 tracking-tight dark:text-white">
            {metrics.total_inside}
        </p>
        <span class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400">
            Dentro de la institución
        </span>
    </div>

    <!-- Ingresos Hoy -->
    <div class="relative overflow-hidden rounded-xl border border-neutral-200 bg-white p-4 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                Ingresos Hoy
            </span>
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400">
                <LogIn class="h-4 w-4" />
            </div>
        </div>
        <p class="mt-2 text-2xl font-black text-neutral-900 tracking-tight dark:text-white">
            {metrics.entries_today}
        </p>
        <span class="text-[11px] font-medium text-neutral-500 dark:text-neutral-400">
            Movimientos válidos
        </span>
    </div>

    <!-- Salidas Hoy -->
    <div class="relative overflow-hidden rounded-xl border border-neutral-200 bg-white p-4 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                Salidas Hoy
            </span>
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                <LogOut class="h-4 w-4" />
            </div>
        </div>
        <p class="mt-2 text-2xl font-black text-neutral-900 tracking-tight dark:text-white">
            {metrics.exits_today}
        </p>
        <span class="text-[11px] font-medium text-neutral-500 dark:text-neutral-400">
            Movimientos válidos
        </span>
    </div>

    <!-- Total Lecturas Hoy -->
    <div class="relative overflow-hidden rounded-xl border border-neutral-200 bg-white p-4 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                Total Lecturas
            </span>
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                <Clock class="h-4 w-4" />
            </div>
        </div>
        <p class="mt-2 text-2xl font-black text-neutral-900 tracking-tight dark:text-white">
            {metrics.total_scans_today}
        </p>
        <span class="text-[11px] font-medium text-neutral-500 dark:text-neutral-400">
            Eventos registrados hoy
        </span>
    </div>
</div>
