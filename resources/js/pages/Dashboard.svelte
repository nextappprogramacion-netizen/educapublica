<script module lang="ts">
    import { dashboard } from '@/routes';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ArrowRight from '@lucide/svelte/icons/arrow-right';
    import ClipboardCheck from '@lucide/svelte/icons/clipboard-check';
    import FileCheck2 from '@lucide/svelte/icons/file-check-2';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import QrCode from '@lucide/svelte/icons/qr-code';
    import ScanLine from '@lucide/svelte/icons/scan-line';
    import Users from '@lucide/svelte/icons/users';
    import type { Component } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';
    import { toUrl } from '@/lib/utils';
    import attendance from '@/routes/attendance';
    import attendanceRegister from '@/routes/attendance-register';
    import institutional from '@/routes/institutional';
    import qr from '@/routes/qr';

    interface ShortcutCard {
        key: string;
        category: string;
        accent: 'institutional' | 'attendance';
        title: string;
        description: string;
        href: string;
        icon: Component<{ class?: string }>;
    }

    const shortcuts: ShortcutCard[] = [
        {
            key: 'students',
            category: 'Gestión Institucional',
            accent: 'institutional',
            title: 'Estudiantes',
            description:
                'Directorio estudiantil, fichas personales, estados e importación y exportación en Excel.',
            href: toUrl(institutional.students.index()),
            icon: GraduationCap,
        },
        {
            key: 'teachers',
            category: 'Gestión Institucional',
            accent: 'institutional',
            title: 'Docentes',
            description:
                'Registro de plana docente, especialidades, tutorías asignadas e importación masiva.',
            href: toUrl(institutional.teachers.index()),
            icon: Users,
        },
        {
            key: 'enrollments',
            category: 'Gestión Institucional',
            accent: 'institutional',
            title: 'Matrículas',
            description:
                'Inscripción por período lectivo y asignación de estudiantes a grados, secciones y turnos.',
            href: toUrl(institutional.enrollments.index()),
            icon: FileCheck2,
        },
        {
            key: 'qr-identification',
            category: 'Control de Asistencia',
            accent: 'attendance',
            title: 'Identificación QR',
            description:
                'Emisión individual o por lotes de códigos QR estudiantiles y descarga de carnés en PDF.',
            href: toUrl(qr.index()),
            icon: QrCode,
        },
        {
            key: 'attendance-scan',
            category: 'Control de Asistencia',
            accent: 'attendance',
            title: 'Control de Asistencia',
            description:
                'Terminal de lectura de ingresos y salidas mediante lector óptico USB o cámara.',
            href: toUrl(attendance.scan()),
            icon: ScanLine,
        },
        {
            key: 'attendance-register',
            category: 'Control de Asistencia',
            accent: 'attendance',
            title: 'Registro de Asistencia',
            description:
                'Panel operativo diario, gestión de incidencias, justificaciones documentadas y reportes.',
            href: toUrl(attendanceRegister.dashboard()),
            icon: ClipboardCheck,
        },
    ];
</script>

<AppHead title="Dashboard" />

<div
    class="flex flex-1 flex-col bg-[#f8f9fa] text-[#212529] dark:bg-neutral-950 dark:text-neutral-100"
>
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-3 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-0.5">
            <h1
                class="text-[16px] font-bold tracking-tight text-[#212529] dark:text-white"
            >
                Panel Principal
            </h1>
            <p class="text-[12px] text-[#6c757d] dark:text-neutral-400">
                Selecciona un módulo para gestionar la operación académica y el control de asistencia escolar.
            </p>
        </div>
    </div>

    <div class="flex-1 p-4 md:p-6">
        <div class="mx-auto w-full max-w-6xl">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {#each shortcuts as card (card.key)}
                    <Link
                        href={card.href}
                        class="group flex flex-col justify-between border border-[#dee2e6] border-l-3 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.03)] transition-all hover:border-[#00A09D] hover:shadow-sm sm:p-5 dark:border-neutral-800 dark:bg-neutral-900 dark:hover:border-teal-400 {card.accent ===
                        'institutional'
                            ? 'border-l-[#714B67] dark:border-l-purple-400'
                            : 'border-l-[#00A09D] dark:border-l-teal-400'}"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <div
                                    class="flex size-10 shrink-0 items-center justify-center border {card.accent ===
                                    'institutional'
                                        ? 'border-[#714B67]/20 bg-[#714B67]/10 text-[#714B67] dark:border-purple-400/25 dark:bg-purple-950/50 dark:text-purple-300'
                                        : 'border-[#00A09D]/25 bg-[#e6f6f5] text-[#007a78] dark:border-teal-400/25 dark:bg-teal-950/60 dark:text-teal-300'}"
                                >
                                    <card.icon class="size-5" />
                                </div>

                                <span
                                    class="px-2 py-0.5 text-[10px] font-bold tracking-wider uppercase {card.accent ===
                                    'institutional'
                                        ? 'bg-[#714B67]/10 text-[#714B67] dark:bg-purple-950/60 dark:text-purple-300'
                                        : 'bg-[#e6f6f5] text-[#007a78] dark:bg-teal-950/60 dark:text-teal-300'}"
                                >
                                    {card.category}
                                </span>
                            </div>

                            <h2
                                class="mt-3.5 text-[15px] font-semibold tracking-tight text-[#212529] transition-colors group-hover:text-[#007a78] dark:text-white dark:group-hover:text-teal-300"
                            >
                                {card.title}
                            </h2>

                            <p
                                class="mt-1.5 text-[12.5px] leading-relaxed text-[#6c757d] dark:text-neutral-400"
                            >
                                {card.description}
                            </p>
                        </div>

                        <div
                            class="mt-4 flex items-center justify-between border-t border-[#eceef0] pt-3 text-[12px] font-semibold text-[#00A09D] dark:border-neutral-800 dark:text-teal-400"
                        >
                            <span>Abrir módulo</span>
                            <ArrowRight
                                class="size-3.5 transition-transform duration-150 group-hover:translate-x-1"
                            />
                        </div>
                    </Link>
                {/each}
            </div>
        </div>
    </div>
</div>
