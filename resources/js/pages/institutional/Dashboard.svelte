<script module lang="ts">
    import institutionalRoutes from '@/routes/institutional';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión Institucional',
                href: institutionalRoutes.dashboard(),
            },
        ],
    };
</script>

<script lang="ts">
    import Building2 from '@lucide/svelte/icons/building-2';
    import Calendar from '@lucide/svelte/icons/calendar';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Clock from '@lucide/svelte/icons/clock';
    import DoorOpen from '@lucide/svelte/icons/door-open';
    import ExternalLink from '@lucide/svelte/icons/external-link';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import Landmark from '@lucide/svelte/icons/landmark';
    import Mail from '@lucide/svelte/icons/mail';
    import MapPin from '@lucide/svelte/icons/map-pin';
    import Phone from '@lucide/svelte/icons/phone';
    import Settings from '@lucide/svelte/icons/settings';
    import Users from '@lucide/svelte/icons/users';
    import AppHead from '@/components/AppHead.svelte';
    import { formatLocalDate, toUrl } from '@/lib/utils';
    import type { Institution, SchoolCalendarEvent, SchoolYear } from '@/types/institutional';

    function getMonthAbbr(dateStr: string): string {
        const months = ['ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL', 'AGO', 'SET', 'OCT', 'NOV', 'DIC'];
        const m = parseInt(dateStr.substring(5, 7), 10);
        return months[m - 1] || dateStr.substring(5, 7);
    }

    let {
        institution,
        currentYear,
        metrics = {
            active_levels: 3,
            total_grades: 14,
            total_classrooms: 16,
            total_shifts: 3,
        },
        upcomingEvents = [],
    }: {
        institution: Institution;
        currentYear?: SchoolYear | null;
        metrics: {
            active_levels: number;
            total_grades: number;
            total_classrooms: number;
            total_shifts: number;
        };
        upcomingEvents: SchoolCalendarEvent[];
    } = $props();
</script>

<AppHead title="Panel Institucional - {institution.name}" />

<div class="space-y-6">
    <!-- Top Institutional Identity Card -->
    <div class="relative overflow-hidden rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-5">
            <div class="flex items-center gap-5">
                {#if institution.logo_url}
                    <img
                        src={institution.logo_url}
                        alt="Logo {institution.name}"
                        class="h-20 w-20 rounded-2xl object-contain border border-neutral-200 bg-neutral-50 p-1.5 shadow-xs dark:border-neutral-700 dark:bg-neutral-800"
                    />
                {:else}
                    <div class="flex h-20 w-20 items-center justify-center rounded-2xl bg-neutral-900 text-white dark:bg-white dark:text-neutral-900 shadow-md">
                        <Landmark class="h-10 w-10" />
                    </div>
                {/if}

                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-black tracking-tight text-neutral-900 dark:text-white">
                            {institution.name}
                        </h1>
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            Institución Activa
                        </span>
                    </div>

                    {#if institution.trade_name}
                        <p class="text-sm font-medium text-neutral-600 dark:text-neutral-400">
                            {institution.trade_name}
                        </p>
                    {/if}

                    <div class="mt-2 flex flex-wrap items-center gap-4 text-xs text-neutral-500 dark:text-neutral-400">
                        {#if institution.modular_code}
                            <span>Cód. Modular: <strong class="text-neutral-800 dark:text-neutral-200">{institution.modular_code}</strong></span>
                        {/if}
                        {#if institution.ruc}
                            <span>RUC: <strong class="text-neutral-800 dark:text-neutral-200">{institution.ruc}</strong></span>
                        {/if}
                        <span class="flex items-center gap-1">
                            <MapPin class="h-3.5 w-3.5 text-neutral-400" />
                            {institution.address} {institution.district ? `(${institution.district}, ${institution.department})` : ''}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Quick actions -->
            <div class="flex flex-wrap items-center gap-2 self-stretch sm:self-center">
                <a
                    href={toUrl(institutionalRoutes.settings.edit())}
                    class="inline-flex flex-1 sm:flex-none items-center justify-center gap-1.5 rounded-xl border border-neutral-200 bg-white px-4 py-2.5 text-xs font-bold text-neutral-800 shadow-xs hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200 dark:hover:bg-neutral-700"
                >
                    <Settings class="h-4 w-4" />
                    <span>Configurar Datos</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Active Year & KPI Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
        <!-- Current School Year Card (Spans 2 cols on LG) -->
        <div class="lg:col-span-2 relative overflow-hidden rounded-2xl border-2 border-emerald-500/40 bg-gradient-to-br from-emerald-500/10 via-emerald-500/5 to-white p-5 shadow-sm dark:to-neutral-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 dark:text-emerald-400">
                    Año Escolar Vigente
                </span>
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-600 px-2.5 py-0.5 text-[11px] font-black uppercase text-white shadow-xs">
                    <CheckCircle2 class="h-3 w-3" />
                    En Curso
                </span>
            </div>

            {#if currentYear}
                <div class="mt-3">
                    <h2 class="text-3xl font-black tracking-tight text-neutral-900 dark:text-white">
                        {currentYear.name}
                    </h2>
                    <p class="mt-1 text-xs text-neutral-600 dark:text-neutral-300">
                        Periodo lectivo: <strong>{formatLocalDate(currentYear.starts_at)}</strong> al <strong>{formatLocalDate(currentYear.ends_at)}</strong>
                    </p>
                    {#if currentYear.enrollment_start_date}
                        <p class="text-[11px] text-neutral-500 dark:text-neutral-400">
                            Matrículas: {formatLocalDate(currentYear.enrollment_start_date)} al {formatLocalDate(currentYear.enrollment_end_date)}
                        </p>
                    {/if}
                </div>
            {:else}
                <div class="mt-3">
                    <h2 class="text-xl font-bold text-neutral-600 dark:text-neutral-400">
                        No hay año escolar activo
                    </h2>
                    <p class="mt-1 text-xs text-neutral-500">
                        Active un año escolar para habilitar las operaciones lectivas.
                    </p>
                </div>
            {/if}

            <div class="mt-4 pt-3 border-t border-emerald-500/20 flex justify-end">
                <a
                    href={toUrl(institutionalRoutes.schoolYears.index())}
                    class="text-xs font-bold text-emerald-700 hover:text-emerald-900 dark:text-emerald-400 inline-flex items-center gap-1"
                >
                    <span>Ver todos los años escolares</span>
                    <ExternalLink class="h-3 w-3" />
                </a>
            </div>
        </div>

        <!-- Levels count -->
        <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase text-neutral-500 dark:text-neutral-400">
                    Niveles
                </span>
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600 dark:bg-blue-950 dark:text-blue-400">
                    <GraduationCap class="h-4 w-4" />
                </div>
            </div>
            <p class="mt-2 text-3xl font-black text-neutral-900 dark:text-white">
                {metrics.active_levels}
            </p>
            <p class="mt-1 text-[11px] text-neutral-500">Inicial, Primaria, Secundaria</p>
        </div>

        <!-- Grades count -->
        <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase text-neutral-500 dark:text-neutral-400">
                    Grados
                </span>
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-purple-50 text-purple-600 dark:bg-purple-950 dark:text-purple-400">
                    <Building2 class="h-4 w-4" />
                </div>
            </div>
            <p class="mt-2 text-3xl font-black text-neutral-900 dark:text-white">
                {metrics.total_grades}
            </p>
            <p class="mt-1 text-[11px] text-neutral-500">Grados académicos activos</p>
        </div>

        <!-- Classrooms count -->
        <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase text-neutral-500 dark:text-neutral-400">
                    Aulas / Secciones
                </span>
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950 dark:text-emerald-400">
                    <DoorOpen class="h-4 w-4" />
                </div>
            </div>
            <p class="mt-2 text-3xl font-black text-neutral-900 dark:text-white">
                {metrics.total_classrooms}
            </p>
            <p class="mt-1 text-[11px] text-neutral-500">{metrics.total_shifts} turnos asignados</p>
        </div>
    </div>

    <!-- Navigation Hub & Upcoming Calendar Events Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Quick Navigation Hub (5 cols) -->
        <div class="lg:col-span-5 space-y-4">
            <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                Módulos de Gestión Institucional
            </h3>

            <div class="grid grid-cols-1 gap-3">
                <a
                    href={toUrl(institutionalRoutes.settings.edit())}
                    class="flex items-center justify-between rounded-xl border border-neutral-200 bg-white p-4 shadow-xs transition-all hover:border-neutral-400 hover:shadow-sm dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-neutral-100 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300">
                            <Building2 class="h-5 w-5" />
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-neutral-900 dark:text-white">Datos del Colegio</h4>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400">Logo, RUC, código modular, dirección y contactos</p>
                        </div>
                    </div>
                    <ExternalLink class="h-4 w-4 text-neutral-400" />
                </a>

                <a
                    href={toUrl(institutionalRoutes.schoolYears.index())}
                    class="flex items-center justify-between rounded-xl border border-neutral-200 bg-white p-4 shadow-xs transition-all hover:border-neutral-400 hover:shadow-sm dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400">
                            <CalendarDays class="h-5 w-5" />
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-neutral-900 dark:text-white">Años Escolares</h4>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400">Creación, activación transaccional y archivo</p>
                        </div>
                    </div>
                    <ExternalLink class="h-4 w-4 text-neutral-400" />
                </a>

                <a
                    href={toUrl(institutionalRoutes.structure.index())}
                    class="flex items-center justify-between rounded-xl border border-neutral-200 bg-white p-4 shadow-xs transition-all hover:border-neutral-400 hover:shadow-sm dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-purple-50 text-purple-700 dark:bg-purple-950 dark:text-purple-400">
                            <GraduationCap class="h-5 w-5" />
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-neutral-900 dark:text-white">Estructura Educativa</h4>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400">Niveles, grados, secciones y catálogo de turnos</p>
                        </div>
                    </div>
                    <ExternalLink class="h-4 w-4 text-neutral-400" />
                </a>

                <a
                    href={toUrl(institutionalRoutes.calendar.index())}
                    class="flex items-center justify-between rounded-xl border border-neutral-200 bg-white p-4 shadow-xs transition-all hover:border-neutral-400 hover:shadow-sm dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-400">
                            <Calendar class="h-5 w-5" />
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-neutral-900 dark:text-white">Calendario Escolar</h4>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400">Feriados nacionales, vacaciones y suspensiones</p>
                        </div>
                    </div>
                    <ExternalLink class="h-4 w-4 text-neutral-400" />
                </a>
            </div>
        </div>

        <!-- Right: Upcoming Calendar Events (7 cols) -->
        <div class="lg:col-span-7">
            <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex items-center justify-between border-b border-neutral-200 px-5 py-4 dark:border-neutral-800">
                    <div class="flex items-center gap-2">
                        <CalendarDays class="h-5 w-5 text-neutral-700 dark:text-neutral-300" />
                        <h3 class="text-base font-bold text-neutral-900 dark:text-white">
                            Próximos Feriados y Eventos en Calendario
                        </h3>
                    </div>
                    <a
                        href={toUrl(institutionalRoutes.calendar.index())}
                        class="text-xs font-bold text-blue-600 hover:text-blue-700 dark:text-blue-400"
                    >
                        Ver calendario completo
                    </a>
                </div>

                {#if upcomingEvents.length === 0}
                    <div class="py-12 text-center text-xs text-neutral-400">
                        No hay feriados ni eventos programados próximamente.
                    </div>
                {:else}
                    <div class="divide-y divide-neutral-100 dark:divide-neutral-800">
                        {#each upcomingEvents as ev (ev.id)}
                            <div class="flex items-center justify-between p-4 transition-colors hover:bg-neutral-50/50 dark:hover:bg-neutral-800/30">
                                <div class="flex items-center gap-3.5">
                                    <div class="flex flex-col items-center justify-center rounded-xl border border-neutral-200 bg-neutral-50 px-2.5 py-1.5 text-center dark:border-neutral-700 dark:bg-neutral-800 shrink-0">
                                        <span class="font-mono text-xs font-black text-neutral-900 dark:text-white">
                                            {ev.start_date.substring(8, 10)}
                                        </span>
                                        <span class="text-[10px] uppercase font-bold text-neutral-400">
                                            {getMonthAbbr(ev.start_date)}
                                        </span>
                                    </div>

                                    <div>
                                        <h4 class="text-xs font-bold text-neutral-900 dark:text-white">
                                            {ev.title}
                                        </h4>
                                        <div class="mt-0.5 flex items-center gap-2 text-[11px] text-neutral-500 dark:text-neutral-400">
                                            <span>{formatLocalDate(ev.start_date)}{ev.end_date !== ev.start_date ? ` al ${formatLocalDate(ev.end_date)}` : ''}</span>
                                            {#if ev.description}
                                                <span>• {ev.description}</span>
                                            {/if}
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-col items-end gap-1">
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {ev.event_type === 'HOLIDAY' ? 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-neutral-100 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300'}">
                                        {ev.event_type}
                                    </span>
                                    {#if ev.affects_attendance}
                                        <span class="text-[10px] font-bold text-rose-600 dark:text-rose-400">
                                            Suspende Asistencia
                                        </span>
                                    {/if}
                                </div>
                            </div>
                        {/each}
                    </div>
                {/if}
            </div>
        </div>
    </div>
</div>
