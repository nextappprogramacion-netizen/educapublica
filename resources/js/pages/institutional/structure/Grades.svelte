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
    import { Link, page, router, useForm } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Search from '@lucide/svelte/icons/search';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import { toUrl } from '@/lib/utils';
    import type {
        Classroom,
        EducationalLevel,
        Grade,
    } from '@/types/institutional';

    let {
        hierarchy = [],
        levels = [],
    }: {
        hierarchy: EducationalLevel[];
        levels: EducationalLevel[];
    } = $props();

    let searchQuery = $state<string>('');
    let selectedLevelId = $state<number | null>(null);

    let dismissedError = $state<string | null>(null);
    const rawPageError = $derived(
        (page.props.errors as Record<string, string> | undefined)?.error ?? null,
    );
    const pageError = $derived(
        rawPageError && rawPageError !== dismissedError ? rawPageError : null,
    );
    $effect(() => {
        if (!rawPageError) dismissedError = null;
    });

    let showModal = $state<boolean>(false);
    let editingGrade = $state<Grade | null>(null);
    const form = useForm({
        educational_level_id: 0,
        name: '',
        code: '',
        display_order: 10,
    });

    let deletingGrade = $state<Grade | null>(null);
    let isDeleting = $state<boolean>(false);

    function getLevelTag(code: string, index: number): string {
        const normalized = code.toUpperCase();
        if (normalized.includes('INI') || index === 0) {
            return 'bg-[#e6f6f5] text-[#007a78] border-[#b3e5e4]';
        }
        if (normalized.includes('PRI') || index === 1) {
            return 'bg-[#f4eef2] text-[#714B67] border-[#dcccd7]';
        }
        return 'bg-[#eaf2fd] text-[#1f5db0] border-[#c5dbf8]';
    }

    function getGradeClassrooms(
        level: EducationalLevel,
        grade: Grade,
    ): Classroom[] {
        const all = level.classrooms ?? [];
        return all.filter(
            (c) =>
                c.grade_id === grade.id ||
                (!c.grade_id &&
                    c.grade.toUpperCase() === grade.name.toUpperCase()),
        );
    }

    const selectedLevelObj = $derived(
        selectedLevelId
            ? hierarchy.find((l) => l.id === selectedLevelId) ?? null
            : null,
    );

    const filteredRows = $derived.by(() => {
        const q = searchQuery.trim().toLowerCase();
        const rows: Array<{
            level: EducationalLevel;
            levelIndex: number;
            grade: Grade;
            sections: Classroom[];
            capacity: number;
        }> = [];
        hierarchy.forEach((level, levelIndex) => {
            if (selectedLevelId !== null && level.id !== selectedLevelId) {
                return;
            }
            for (const grade of level.grades ?? []) {
                if (
                    q &&
                    !grade.name.toLowerCase().includes(q) &&
                    !grade.code.toLowerCase().includes(q) &&
                    !level.name.toLowerCase().includes(q)
                ) {
                    continue;
                }
                const sections = getGradeClassrooms(level, grade);
                rows.push({
                    level,
                    levelIndex,
                    grade,
                    sections,
                    capacity: sections.reduce(
                        (acc, c) => acc + (c.capacity ?? 30),
                        0,
                    ),
                });
            }
        });
        return rows;
    });

    function openCreate() {
        editingGrade = null;
        form.clearErrors();
        const targetLevelId =
            selectedLevelId ?? levels[0]?.id ?? hierarchy[0]?.id ?? 0;
        const levelGrades =
            hierarchy.find((l) => l.id === targetLevelId)?.grades ?? [];
        form.educational_level_id = targetLevelId;
        form.name = '';
        form.code = '';
        form.display_order =
            levelGrades.length > 0
                ? Math.max(...levelGrades.map((g) => g.display_order ?? 0)) + 10
                : 10;
        showModal = true;
    }

    function openEdit(grade: Grade) {
        editingGrade = grade;
        form.clearErrors();
        form.educational_level_id = grade.educational_level_id;
        form.name = (grade.name || '').toUpperCase();
        form.code = (grade.code || '').toUpperCase();
        form.display_order = grade.display_order ?? 10;
        showModal = true;
    }

    function handleSave(e: Event) {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            name: data.name.trim().toUpperCase(),
            code: data.code.trim().toUpperCase(),
        }));
        if (editingGrade) {
            form.put(
                toUrl(
                    institutionalRoutes.grades.update({
                        grade: editingGrade.id,
                    }),
                ),
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        showModal = false;
                        editingGrade = null;
                    },
                },
            );
        } else {
            form.post(toUrl(institutionalRoutes.grades.store()), {
                preserveScroll: true,
                onSuccess: () => {
                    showModal = false;
                    form.reset();
                },
            });
        }
    }

    function confirmDelete() {
        if (!deletingGrade) return;
        isDeleting = true;
        router.delete(
            toUrl(
                institutionalRoutes.grades.destroy({ grade: deletingGrade.id }),
            ),
            {
                preserveScroll: true,
                onSuccess: () => {
                    deletingGrade = null;
                },
                onFinish: () => {
                    isDeleting = false;
                },
            },
        );
    }
</script>

<AppHead title="Estructura Educativa - Grados" />

<div class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f8f9fa] dark:bg-neutral-950">
    <!-- Odoo 13 Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div
            class="flex flex-col gap-2.5 md:flex-row md:items-center md:justify-between"
        >
            <div class="flex items-center gap-2 text-[17px]">
                <span class="text-[#777] dark:text-neutral-400">
                    Estructura Educativa
                </span>
                <span class="text-[#adb5bd]">/</span>
                <h1 class="font-medium text-[#4c4c4c] dark:text-white">
                    Grados
                </h1>
            </div>

            <div
                class="flex min-h-[30px] w-full flex-wrap items-center gap-1 border-b border-[#ced4da] pb-0.5 focus-within:border-[#00A09D] md:max-w-md dark:border-neutral-700"
            >
                {#if selectedLevelObj}
                    <span
                        class="inline-flex items-center overflow-hidden border border-[#ced4da] text-[11px]"
                    >
                        <span
                            class="bg-[#714B67] px-1.5 py-0.5 font-medium text-white"
                        >
                            Nivel
                        </span>
                        <span class="bg-[#f8f9fa] px-1.5 py-0.5 text-[#4c4c4c]">
                            {selectedLevelObj.name}
                        </span>
                        <button
                            type="button"
                            onclick={() => (selectedLevelId = null)}
                            class="bg-[#f8f9fa] px-1 py-0.5 text-[#6c757d] hover:text-rose-600"
                        >
                            ×
                        </button>
                    </span>
                {/if}
                <input
                    type="search"
                    bind:value={searchQuery}
                    oninput={(e) =>
                        (searchQuery = e.currentTarget.value.toUpperCase())}
                    placeholder="BUSCAR GRADO O CÓDIGO..."
                    class="min-w-[120px] flex-1 bg-transparent px-1 py-0.5 text-xs uppercase text-[#4c4c4c] placeholder:text-[#8f8f8f] focus:outline-none dark:text-neutral-100"
                />
                <Search class="h-3.5 w-3.5 text-[#6c757d]" />
            </div>
        </div>

        <div
            class="mt-2.5 flex flex-wrap items-center justify-between gap-2.5"
        >
            <button
                type="button"
                onclick={openCreate}
                class="bg-[#00A09D] px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
            >
                Crear
            </button>

            <div class="flex items-center gap-2 text-xs">
                <select
                    aria-label="Filtrar por nivel"
                    value={selectedLevelId ? String(selectedLevelId) : ''}
                    onchange={(e) => {
                        const v = (e.currentTarget as HTMLSelectElement).value;
                        selectedLevelId = v ? Number(v) : null;
                    }}
                    class="border border-[#ced4da] bg-white px-2 py-1 text-xs text-[#4c4c4c] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <option value="">Nivel: Todos</option>
                    {#each hierarchy as lvl (lvl.id)}
                        <option value={String(lvl.id)}>{lvl.name}</option>
                    {/each}
                </select>
                <span class="tabular-nums text-[#6c757d]">
                    {filteredRows.length} registros
                </span>
            </div>
        </div>
    </div>

    {#if pageError}
        <div
            role="alert"
            class="flex items-center justify-between border-b border-rose-200 bg-rose-50 px-4 py-2.5 text-xs text-rose-800 md:px-6"
        >
            <div class="flex items-center gap-2">
                <AlertCircle class="h-4 w-4 text-rose-600" />
                <span>{pageError}</span>
            </div>
            <button
                type="button"
                onclick={() => (dismissedError = rawPageError)}
            >
                <X class="h-4 w-4" />
            </button>
        </div>
    {/if}

    <div class="min-h-0 flex-1 overflow-y-auto bg-white dark:bg-neutral-900">
        <div class="overflow-x-auto">
            <table
                class="w-full min-w-[640px] border-collapse text-left text-[13px]"
            >
                <thead class="sticky top-0 z-10">
                    <tr
                        class="border-b border-[#dee2e6] bg-[#f8f9fa] text-[12px] font-bold text-[#4c4c4c] dark:border-neutral-800 dark:bg-neutral-800/80 dark:text-neutral-200"
                    >
                        <th class="px-4 py-2.5">Grado</th>
                        <th class="px-4 py-2.5">Código</th>
                        <th class="px-4 py-2.5">Nivel Educativo</th>
                        <th class="px-4 py-2.5">Orden</th>
                        <th class="px-4 py-2.5">Secciones</th>
                        <th class="px-4 py-2.5">Aforo</th>
                        <th class="px-4 py-2.5 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody
                    class="divide-y divide-[#eceef0] dark:divide-neutral-800"
                >
                    {#each filteredRows as row (row.grade.id)}
                        <tr
                            class="even:bg-[#fcfcfc] hover:bg-[#eef7f7]/60 dark:even:bg-neutral-900/60 dark:hover:bg-neutral-800/50"
                        >
                            <td
                                class="px-4 py-2.5 font-semibold text-[#212529] dark:text-white"
                            >
                                {row.grade.name}
                            </td>
                            <td
                                class="px-4 py-2.5 font-mono text-xs text-[#6c757d]"
                            >
                                {row.grade.code}
                            </td>
                            <td class="px-4 py-2.5">
                                <span
                                    class="inline-flex border px-2 py-0.5 text-[11px] font-semibold {getLevelTag(
                                        row.level.code,
                                        row.levelIndex,
                                    )}"
                                >
                                    {row.level.name}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 font-mono text-xs text-[#6c757d]">
                                #{row.grade.display_order ?? 0}
                            </td>
                            <td class="px-4 py-2.5">
                                {#if row.sections.length > 0}
                                    <div class="flex flex-wrap gap-1">
                                        {#each row.sections as sec (sec.id)}
                                            <span
                                                class="border border-[#ced4da] bg-[#f8f9fa] px-1.5 py-0.5 text-[11px] font-semibold text-[#4c4c4c] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                                            >
                                                {sec.section}
                                            </span>
                                        {/each}
                                    </div>
                                {:else}
                                    <span class="text-xs italic text-[#8f8f8f]">
                                        Sin secciones
                                    </span>
                                {/if}
                            </td>
                            <td class="px-4 py-2.5 tabular-nums text-xs">
                                {row.capacity} alumnos
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <Link
                                        href={toUrl(
                                            institutionalRoutes.structure.classrooms(
                                                {
                                                    query: {
                                                        level_id: row.level.id,
                                                    },
                                                },
                                            ),
                                        )}
                                        class="border border-[#ced4da] bg-white px-2 py-0.5 text-[11px] font-medium text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                    >
                                        Aulas
                                    </Link>
                                    <button
                                        type="button"
                                        onclick={() => openEdit(row.grade)}
                                        title="Editar"
                                        class="p-1 text-[#6c757d] hover:bg-[#e9ecef] hover:text-[#00A09D]"
                                    >
                                        <Pencil class="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        onclick={() =>
                                            (deletingGrade = row.grade)}
                                        title="Eliminar"
                                        class="p-1 text-[#6c757d] hover:bg-rose-50 hover:text-rose-600"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    {:else}
                        <tr>
                            <td
                                colspan="7"
                                class="px-4 py-12 text-center text-xs text-[#6c757d]"
                            >
                                No se encontraron grados.
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    </div>

    <!-- Odoo 13 Footer -->
    <footer
        class="mt-auto flex items-center justify-between border-t border-[#dee2e6] bg-white px-4 py-2.5 text-xs text-[#6c757d] md:px-6 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-400"
    >
        <span>
            <strong class="text-[#212529] dark:text-white">
                {filteredRows.length}
            </strong> grados ·
            <strong class="text-[#212529] dark:text-white">
                {hierarchy.length}
            </strong> niveles
        </span>
        <span>Gestión Institucional · Grados</span>
    </footer>
</div>

{#if showModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (showModal = false)}
            class="fixed inset-0 bg-black/45"
        ></button>
        <div
            role="dialog"
            aria-modal="true"
            class="relative z-10 w-full max-w-md border border-[#dee2e6] bg-white shadow-xl dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3"
            >
                <h3 class="text-sm font-bold text-[#212529] dark:text-white">
                    {editingGrade ? 'Editar Grado' : 'Crear Grado'}
                </h3>
                <button type="button" onclick={() => (showModal = false)}>
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <form onsubmit={handleSave} class="space-y-3.5 p-5">
                {#if !editingGrade}
                    <div>
                        <label
                            for="g-level"
                            class="block text-xs font-semibold text-[#4c4c4c]"
                        >
                            Nivel Educativo *
                        </label>
                        <select
                            id="g-level"
                            bind:value={form.educational_level_id}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            {#each levels as lvl (lvl.id)}
                                <option value={lvl.id}>{lvl.name}</option>
                            {/each}
                        </select>
                    </div>
                {/if}
                <div>
                    <label
                        for="g-name"
                        class="block text-xs font-semibold text-[#4c4c4c]"
                    >
                        Nombre del Grado *
                    </label>
                    <input
                        id="g-name"
                        type="text"
                        required
                        bind:value={form.name}
                        oninput={(e) =>
                            (form.name = e.currentTarget.value.toUpperCase())}
                        class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                    />
                    {#if form.errors.name}
                        <p class="mt-1 text-xs text-rose-600">
                            {form.errors.name}
                        </p>
                    {/if}
                </div>
                <div class="grid grid-cols-2 gap-3">
                    {#if !editingGrade}
                        <div>
                            <label
                                for="g-code"
                                class="block text-xs font-semibold text-[#4c4c4c]"
                            >
                                Código *
                            </label>
                            <input
                                id="g-code"
                                type="text"
                                required
                                bind:value={form.code}
                                oninput={(e) =>
                                    (form.code =
                                        e.currentTarget.value.toUpperCase())}
                                class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 font-mono text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                            />
                            {#if form.errors.code}
                                <p class="mt-1 text-xs text-rose-600">
                                    {form.errors.code}
                                </p>
                            {/if}
                        </div>
                    {/if}
                    <div>
                        <label
                            for="g-order"
                            class="block text-xs font-semibold text-[#4c4c4c]"
                        >
                            Orden
                        </label>
                        <input
                            id="g-order"
                            type="number"
                            bind:value={form.display_order}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                    </div>
                </div>
                <div class="flex gap-2 border-t border-[#dee2e6] pt-3.5">
                    <button
                        type="submit"
                        disabled={form.processing}
                        class="bg-[#00A09D] px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-[#008784]"
                    >
                        Guardar
                    </button>
                    <button
                        type="button"
                        onclick={() => (showModal = false)}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c]"
                    >
                        Descartar
                    </button>
                </div>
            </form>
        </div>
    </div>
{/if}

{#if deletingGrade}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (deletingGrade = null)}
            class="fixed inset-0 bg-black/45"
        ></button>
        <div
            role="dialog"
            aria-modal="true"
            class="relative z-10 w-full max-w-md border border-[#dee2e6] bg-white shadow-xl dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3"
            >
                <div class="flex items-center gap-2 text-rose-600">
                    <AlertTriangle class="h-4 w-4" />
                    <h3 class="text-sm font-bold">Eliminar Grado</h3>
                </div>
                <button type="button" onclick={() => (deletingGrade = null)}>
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <div class="p-5 text-xs">
                <p>
                    ¿Eliminar el grado <strong>{deletingGrade.name}</strong>?
                </p>
                <div class="mt-4 flex gap-2 border-t border-[#dee2e6] pt-3">
                    <button
                        type="button"
                        disabled={isDeleting}
                        onclick={confirmDelete}
                        class="bg-rose-600 px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-rose-700"
                    >
                        {isDeleting ? 'Eliminando...' : 'Aceptar'}
                    </button>
                    <button
                        type="button"
                        onclick={() => (deletingGrade = null)}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c]"
                    >
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}
