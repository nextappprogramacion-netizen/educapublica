<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import Search from '@lucide/svelte/icons/search';
    import X from '@lucide/svelte/icons/x';
    import { router } from '@inertiajs/svelte';
    import qrRoutes from '@/routes/qr';
    import type { EducationalLevel, Classroom, SchoolYear } from '@/types';

    let {
        filters = {},
        formData,
    }: {
        filters: Record<string, any>;
        formData: {
            levels: EducationalLevel[];
            classrooms: Classroom[];
            schoolYears: SchoolYear[];
            activeYear?: SchoolYear | null;
        };
    } = $props();

    let search = $state(filters.search || '');
    let code = $state(filters.code || '');
    let educational_level_id = $state(filters.educational_level_id || '');
    let classroom_id = $state(filters.classroom_id || '');
    let qr_status = $state(filters.qr_status || '');

    const filteredClassrooms = $derived(
        educational_level_id
            ? formData.classrooms.filter(c => c.educational_level_id === Number(educational_level_id))
            : formData.classrooms
    );

    function applyFilters() {
        router.get(
            qrRoutes.index(),
            {
                search: search || undefined,
                code: code || undefined,
                educational_level_id: educational_level_id || undefined,
                classroom_id: classroom_id || undefined,
                qr_status: qr_status || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        );
    }

    function clearFilters() {
        search = '';
        code = '';
        educational_level_id = '';
        classroom_id = '';
        qr_status = '';
        router.get(qrRoutes.index(), {}, { preserveScroll: true });
    }
</script>

<div class="rounded-2xl border border-neutral-200/80 bg-white p-4 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <!-- Search Name / Doc -->
        <div class="relative">
            <Search class="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-neutral-400" />
            <input
                type="text"
                bind:value={search}
                onkeydown={(e) => e.key === 'Enter' && applyFilters()}
                placeholder="Buscar por alumno o DNI..."
                class="h-10 w-full rounded-xl border border-neutral-200 bg-neutral-50/50 pl-9 pr-3 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-blue-500 focus:bg-white focus:outline-none dark:border-neutral-800 dark:bg-neutral-950 dark:text-white"
            />
        </div>

        <!-- Level -->
        <div>
            <select
                bind:value={educational_level_id}
                onchange={() => {
                    classroom_id = '';
                    applyFilters();
                }}
                class="h-10 w-full rounded-xl border border-neutral-200 bg-neutral-50/50 px-3 text-sm text-neutral-900 focus:border-blue-500 focus:bg-white focus:outline-none dark:border-neutral-800 dark:bg-neutral-950 dark:text-white"
            >
                <option value="">Todos los niveles</option>
                {#each formData.levels as level (level.id)}
                    <option value={level.id}>{level.name}</option>
                {/each}
            </select>
        </div>

        <!-- Classroom -->
        <div>
            <select
                bind:value={classroom_id}
                onchange={applyFilters}
                class="h-10 w-full rounded-xl border border-neutral-200 bg-neutral-50/50 px-3 text-sm text-neutral-900 focus:border-blue-500 focus:bg-white focus:outline-none dark:border-neutral-800 dark:bg-neutral-950 dark:text-white"
            >
                <option value="">Todas las aulas</option>
                {#each filteredClassrooms as room (room.id)}
                    <option value={room.id}>{room.full_name || `${room.grade} - ${room.section}`}</option>
                {/each}
            </select>
        </div>

        <!-- QR Status -->
        <div>
            <select
                bind:value={qr_status}
                onchange={applyFilters}
                class="h-10 w-full rounded-xl border border-neutral-200 bg-neutral-50/50 px-3 text-sm text-neutral-900 focus:border-blue-500 focus:bg-white focus:outline-none dark:border-neutral-800 dark:bg-neutral-950 dark:text-white"
            >
                <option value="">Estado QR: Todos</option>
                <option value="WITH_QR">Con QR Activo</option>
                <option value="WITHOUT_QR">Sin QR</option>
                <option value="REVOKED">QR Revocado</option>
            </select>
        </div>

        <!-- Action buttons -->
        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick={applyFilters}
                class="h-10 flex-1 rounded-xl bg-blue-600 px-4 text-sm font-semibold text-white shadow-2xs transition-colors hover:bg-blue-700 focus:outline-none"
            >
                Filtrar
            </button>
            <button
                type="button"
                onclick={clearFilters}
                title="Limpiar filtros"
                class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-neutral-200 text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 dark:border-neutral-800 dark:hover:bg-neutral-800 dark:hover:text-white"
            >
                <X class="size-4" />
            </button>
        </div>
    </div>
</div>
