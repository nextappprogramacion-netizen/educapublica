<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import Search from '@lucide/svelte/icons/search';
    import X from '@lucide/svelte/icons/x';
    import qrRoutes from '@/routes/qr';
    import type {
        Classroom,
        EducationalLevel,
        SchoolShiftSummary,
        SchoolYear,
    } from '@/types';

    let {
        filters = {},
        formData,
    }: {
        filters: Record<string, any>;
        formData: {
            levels: EducationalLevel[];
            shifts?: SchoolShiftSummary[];
            classrooms: Classroom[];
            schoolYears: SchoolYear[];
            activeYear?: SchoolYear | null;
        };
    } = $props();

    let search = $state(filters.search || '');
    let code = $state(filters.code || '');
    let educational_level_id = $state(filters.educational_level_id || '');
    let school_shift_id = $state(filters.school_shift_id || '');
    let classroom_id = $state(filters.classroom_id || '');
    let qr_status = $state(filters.qr_status || '');

    const filteredClassrooms = $derived.by(() => {
        return formData.classrooms.filter((c) => {
            if (educational_level_id && c.educational_level_id !== Number(educational_level_id)) {
                return false;
            }
            if (
                school_shift_id &&
                String(c.school_shift_id ?? c.shift?.id ?? '') !== String(school_shift_id)
            ) {
                return false;
            }
            return true;
        });
    });

    const hasActiveFilters = $derived(
        Boolean(
            search ||
                code ||
                educational_level_id ||
                school_shift_id ||
                classroom_id ||
                qr_status,
        ),
    );

    function applyFilters() {
        router.get(
            qrRoutes.index(),
            {
                search: search || undefined,
                code: code || undefined,
                educational_level_id: educational_level_id || undefined,
                school_shift_id: school_shift_id || undefined,
                classroom_id: classroom_id || undefined,
                qr_status: qr_status || undefined,
                per_page: filters.per_page || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
            },
        );
    }

    function clearFilters() {
        search = '';
        code = '';
        educational_level_id = '';
        school_shift_id = '';
        classroom_id = '';
        qr_status = '';
        router.get(
            qrRoutes.index(),
            { per_page: filters.per_page || undefined },
            { preserveScroll: true },
        );
    }
</script>

<div class="flex flex-wrap items-center gap-2 border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-2 dark:border-neutral-800 dark:bg-neutral-950/60">
    <!-- Search Name / Doc -->
    <div class="relative min-w-[200px] flex-1 sm:max-w-xs">
        <Search class="pointer-events-none absolute left-2.5 top-1/2 size-3.5 -translate-y-1/2 text-[#6c757d]" />
        <input
            type="text"
            bind:value={search}
            onkeydown={(e) => e.key === 'Enter' && applyFilters()}
            placeholder="Buscar alumno, código o DNI..."
            class="h-8 w-full border border-[#ced4da] bg-white pl-8 pr-3 text-[13px] text-[#212529] placeholder:text-[#6c757d] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
        />
    </div>

    <!-- Level -->
    <select
        bind:value={educational_level_id}
        onchange={() => {
            classroom_id = '';
            applyFilters();
        }}
        class="h-8 border border-[#ced4da] bg-white px-2.5 text-[12px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
    >
        <option value="">Nivel: Todos</option>
        {#each formData.levels as level (level.id)}
            <option value={level.id}>{level.name}</option>
        {/each}
    </select>

    <!-- Shift (Turno) -->
    <select
        aria-label="Filtrar por turno"
        bind:value={school_shift_id}
        onchange={() => {
            classroom_id = '';
            applyFilters();
        }}
        class="h-8 border border-[#ced4da] bg-white px-2.5 text-[12px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
    >
        <option value="">Turno: Todos</option>
        {#each formData.shifts ?? [] as shift (shift.id)}
            <option value={shift.id}>{shift.name}</option>
        {/each}
    </select>

    <!-- Classroom -->
    <select
        bind:value={classroom_id}
        onchange={applyFilters}
        class="h-8 border border-[#ced4da] bg-white px-2.5 text-[12px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
    >
        <option value="">Aula: Todas</option>
        {#each filteredClassrooms as room (room.id)}
            <option value={room.id}>
                {room.full_name || `${room.grade} - ${room.section}`}{room.shift ? ` (${room.shift.name})` : ''}
            </option>
        {/each}
    </select>

    <!-- QR Status -->
    <select
        bind:value={qr_status}
        onchange={applyFilters}
        class="h-8 border border-[#ced4da] bg-white px-2.5 text-[12px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
    >
        <option value="">Estado QR: Todos</option>
        <option value="WITH_QR">Con QR Activo</option>
        <option value="WITHOUT_QR">Sin QR</option>
        <option value="REVOKED">QR Revocado</option>
    </select>

    <!-- Action buttons -->
    <div class="flex items-center gap-1.5">
        <button
            type="button"
            onclick={applyFilters}
            class="inline-flex h-8 items-center border border-[#00A09D] bg-[#00A09D] px-3 text-[12px] font-semibold uppercase tracking-wide text-white transition-colors hover:bg-[#008784]"
        >
            Filtrar
        </button>
        {#if hasActiveFilters}
            <button
                type="button"
                onclick={clearFilters}
                title="Limpiar filtros"
                class="inline-flex h-8 items-center gap-1 border border-[#ced4da] bg-white px-2.5 text-[12px] font-medium text-[#4c4c4c] hover:bg-[#f0f2f5] hover:text-[#212529] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300 dark:hover:bg-neutral-800"
            >
                <X class="size-3.5" />
                <span>Limpiar</span>
            </button>
        {/if}
    </div>
</div>
