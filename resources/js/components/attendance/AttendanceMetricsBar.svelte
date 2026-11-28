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

<div
    class="grid grid-cols-2 divide-y divide-[#dee2e6] border border-[#dee2e6] bg-white lg:grid-cols-4 lg:divide-x lg:divide-y-0 dark:divide-neutral-800 dark:border-neutral-800 dark:bg-neutral-900"
>
    <!-- Alumnos en Sede Ahora -->
    <div class="flex items-center justify-between px-4 py-3">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#6c757d]">
                Alumnos en Sede
            </span>
            <p class="mt-0.5 text-2xl font-bold tracking-tight text-[#00A09D] dark:text-teal-400">
                {metrics.total_inside}
            </p>
            <span class="text-[11px] text-[#6c757d]">Dentro de la institución</span>
        </div>
        <div
            class="flex size-9 shrink-0 items-center justify-center border border-[#00A09D]/30 bg-[#e6f6f5] text-[#00A09D] dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-400"
        >
            <Users class="size-4" />
        </div>
    </div>

    <!-- Ingresos Hoy -->
    <div class="flex items-center justify-between border-l border-[#dee2e6] px-4 py-3 lg:border-l-0 dark:border-neutral-800">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#6c757d]">
                Ingresos Hoy
            </span>
            <p class="mt-0.5 text-2xl font-bold tracking-tight text-[#212529] dark:text-white">
                {metrics.entries_today}
            </p>
            <span class="text-[11px] text-[#6c757d]">Movimientos válidos</span>
        </div>
        <div
            class="flex size-9 shrink-0 items-center justify-center border border-[#00A09D]/30 bg-[#e6f6f5] text-[#00A09D] dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-400"
        >
            <LogIn class="size-4" />
        </div>
    </div>

    <!-- Salidas Hoy -->
    <div class="flex items-center justify-between px-4 py-3">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#6c757d]">
                Salidas Hoy
            </span>
            <p class="mt-0.5 text-2xl font-bold tracking-tight text-[#714B67] dark:text-purple-300">
                {metrics.exits_today}
            </p>
            <span class="text-[11px] text-[#6c757d]">Movimientos válidos</span>
        </div>
        <div
            class="flex size-9 shrink-0 items-center justify-center border border-[#714B67]/30 bg-purple-50 text-[#714B67] dark:border-purple-800 dark:bg-purple-950/60 dark:text-purple-300"
        >
            <LogOut class="size-4" />
        </div>
    </div>

    <!-- Total Lecturas Hoy -->
    <div class="flex items-center justify-between border-l border-[#dee2e6] px-4 py-3 lg:border-l-0 dark:border-neutral-800">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#6c757d]">
                Total Lecturas
            </span>
            <p class="mt-0.5 text-2xl font-bold tracking-tight text-[#212529] dark:text-white">
                {metrics.total_scans_today}
            </p>
            <span class="text-[11px] text-[#6c757d]">Eventos registrados hoy</span>
        </div>
        <div
            class="flex size-9 shrink-0 items-center justify-center border border-[#dee2e6] bg-[#f8f9fa] text-[#4c4c4c] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
        >
            <Clock class="size-4" />
        </div>
    </div>
</div>
