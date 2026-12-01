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
    import type { EducationalLevel } from '@/types/institutional';

    let {
        hierarchy = [],
    }: {
        hierarchy: EducationalLevel[];
    } = $props();

    let searchQuery = $state<string>('');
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
    let editingLevel = $state<EducationalLevel | null>(null);
    const form = useForm({
        name: '',
        code: '',
        description: '',
        is_active: true,
    });

    let deletingLevel = $state<EducationalLevel | null>(null);
    let isDeleting = $state<boolean>(false);

    function getLevelAccent(code: string, index: number) {
        const normalized = code.toUpperCase();
        if (normalized.includes('INI') || index === 0) {
            return {
                borderLeft: 'border-l-[#00A09D]',
                tag: 'bg-[#e6f6f5] text-[#007a78] border-[#b3e5e4]',
            };
        }
        if (normalized.includes('PRI') || index === 1) {
            return {
                borderLeft: 'border-l-[#714B67]',
                tag: 'bg-[#f4eef2] text-[#714B67] border-[#dcccd7]',
            };
        }
        return {
            borderLeft: 'border-l-[#2c7be5]',
            tag: 'bg-[#eaf2fd] text-[#1f5db0] border-[#c5dbf8]',
        };
    }

    const filteredLevels = $derived.by(() => {
        const q = searchQuery.trim().toLowerCase();
        if (!q) return hierarchy;
        return hierarchy.filter(
            (l) =>
                l.name.toLowerCase().includes(q) ||
                l.code.toLowerCase().includes(q) ||
                (l.description ?? '').toLowerCase().includes(q),
        );
    });

    function openCreate() {
        editingLevel = null;
        form.clearErrors();
        form.name = '';
        form.code = '';
        form.description = '';
        form.is_active = true;
        showModal = true;
    }

    function openEdit(level: EducationalLevel) {
        editingLevel = level;
        form.clearErrors();
        form.name = (level.name || '').toUpperCase();
        form.code = (level.code || '').toUpperCase();
        form.description = (level.description ?? '').toUpperCase();
        form.is_active = level.is_active !== false;
        showModal = true;
    }

    function handleSave(e: Event) {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            name: data.name.trim().toUpperCase(),
            code: data.code.trim().toUpperCase(),
            description: data.description.trim().toUpperCase(),
        }));
        if (editingLevel) {
            form.put(
                toUrl(
                    institutionalRoutes.levels.update({
                        educationalLevel: editingLevel.id,
                    }),
                ),
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        showModal = false;
                        editingLevel = null;
                    },
                },
            );
        } else {
            form.post(toUrl(institutionalRoutes.levels.store()), {
                preserveScroll: true,
                onSuccess: () => {
                    showModal = false;
                    form.reset();
                },
            });
        }
    }

    function confirmDelete() {
        if (!deletingLevel) return;
        isDeleting = true;
        router.delete(
            toUrl(
                institutionalRoutes.levels.destroy({
                    educationalLevel: deletingLevel.id,
                }),
            ),
            {
                preserveScroll: true,
                onSuccess: () => {
                    deletingLevel = null;
                },
                onFinish: () => {
                    isDeleting = false;
                },
            },
        );
    }
</script>

<AppHead title="Niveles y Grados - Nivel Educativo" />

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
                    Niveles y Grados
                </span>
                <span class="text-[#adb5bd]">/</span>
                <h1 class="font-medium text-[#4c4c4c] dark:text-white">
                    Nivel Educativo
                </h1>
            </div>

            <div
                class="flex min-h-[30px] w-full items-center gap-1 border-b border-[#ced4da] pb-0.5 focus-within:border-[#00A09D] md:max-w-md dark:border-neutral-700"
            >
                <input
                    type="search"
                    bind:value={searchQuery}
                    oninput={(e) =>
                        (searchQuery = e.currentTarget.value.toUpperCase())}
                    placeholder="BUSCAR NIVEL EDUCATIVO..."
                    class="flex-1 bg-transparent px-1 py-0.5 text-xs uppercase text-[#4c4c4c] placeholder:text-[#8f8f8f] focus:outline-none dark:text-neutral-100"
                />
                <Search class="h-3.5 w-3.5 text-[#6c757d]" />
            </div>
        </div>

        <div class="mt-2.5 flex items-center justify-between gap-2.5">
            <button
                type="button"
                onclick={openCreate}
                class="bg-[#00A09D] px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
            >
                Crear
            </button>
            <span class="text-xs tabular-nums text-[#6c757d]">
                {filteredLevels.length} niveles
            </span>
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

    <div
        class="grid min-h-0 flex-1 grid-cols-1 content-start gap-3 overflow-y-auto p-4 md:grid-cols-2 lg:grid-cols-3 md:px-6"
    >
        {#each filteredLevels as level, idx (level.id)}
            {@const accent = getLevelAccent(level.code, idx)}
            <article
                class="flex flex-col justify-between border border-[#dee2e6] border-l-[3px] {accent.borderLeft} bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)] dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span
                                class="border px-1.5 py-0.5 font-mono text-[10px] font-bold uppercase {accent.tag}"
                            >
                                {level.code}
                            </span>
                            <h3
                                class="mt-1.5 text-sm font-bold text-[#212529] dark:text-white"
                            >
                                {level.name}
                            </h3>
                        </div>
                        <span
                            class="px-2 py-0.5 text-[11px] font-semibold {level.is_active !==
                            false
                                ? 'bg-[#e6f6f5] text-[#007a78]'
                                : 'bg-[#e9ecef] text-[#6c757d]'}"
                        >
                            {level.is_active !== false ? 'Activo' : 'Inactivo'}
                        </span>
                    </div>

                    <p class="mt-2 text-xs text-[#6c757d] dark:text-neutral-400">
                        {level.description || 'Sin descripción.'}
                    </p>

                    <div
                        class="mt-3 flex items-center gap-4 border-t border-[#eceef0] pt-2.5 text-xs text-[#4c4c4c] dark:border-neutral-800 dark:text-neutral-300"
                    >
                        <span>
                            <strong>{level.grades?.length ?? 0}</strong> grados
                        </span>
                        <span>
                            <strong>{level.classrooms?.length ?? 0}</strong>
                            aulas
                        </span>
                    </div>
                </div>

                <div
                    class="mt-3 flex items-center justify-between border-t border-[#eceef0] pt-2.5 dark:border-neutral-800"
                >
                    <Link
                        href={toUrl(
                            institutionalRoutes.structure.classrooms({
                                query: { level_id: level.id },
                            }),
                        )}
                        class="text-xs font-semibold text-[#00A09D] hover:underline"
                    >
                        Ver Aulas →
                    </Link>
                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            onclick={() => openEdit(level)}
                            title="Editar"
                            class="p-1 text-[#6c757d] hover:bg-[#e9ecef] hover:text-[#00A09D]"
                        >
                            <Pencil class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            onclick={() => (deletingLevel = level)}
                            title="Eliminar"
                            class="p-1 text-[#6c757d] hover:bg-rose-50 hover:text-rose-600"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>
            </article>
        {/each}
    </div>

    <footer
        class="mt-auto flex items-center justify-between border-t border-[#dee2e6] bg-white px-4 py-2.5 text-xs text-[#6c757d] md:px-6 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-400"
    >
        <span>
            <strong class="text-[#212529] dark:text-white">
                {filteredLevels.length}
            </strong> niveles educativos
        </span>
        <span>Gestión Institucional · Nivel Educativo</span>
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
                    {editingLevel
                        ? 'Editar Nivel Educativo'
                        : 'Crear Nivel Educativo'}
                </h3>
                <button type="button" onclick={() => (showModal = false)}>
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <form onsubmit={handleSave} class="space-y-3.5 p-5">
                <div>
                    <label
                        for="l-name"
                        class="block text-xs font-semibold text-[#4c4c4c]"
                    >
                        Nombre *
                    </label>
                    <input
                        id="l-name"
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
                <div>
                    <label
                        for="l-code"
                        class="block text-xs font-semibold text-[#4c4c4c]"
                    >
                        Código *
                    </label>
                    <input
                        id="l-code"
                        type="text"
                        required
                        bind:value={form.code}
                        oninput={(e) =>
                            (form.code = e.currentTarget.value.toUpperCase())}
                        class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 font-mono text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                    />
                    {#if form.errors.code}
                        <p class="mt-1 text-xs text-rose-600">
                            {form.errors.code}
                        </p>
                    {/if}
                </div>
                <div>
                    <label
                        for="l-desc"
                        class="block text-xs font-semibold text-[#4c4c4c]"
                    >
                        Descripción
                    </label>
                    <textarea
                        id="l-desc"
                        rows="2"
                        bind:value={form.description}
                        oninput={(e) =>
                            (form.description =
                                e.currentTarget.value.toUpperCase())}
                        class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                    ></textarea>
                </div>
                {#if editingLevel}
                    <div class="flex items-center gap-2">
                        <input
                            id="l-active"
                            name="is_active"
                            type="checkbox"
                            bind:checked={form.is_active}
                            class="accent-[#00A09D]"
                        />
                        <label
                            for="l-active"
                            class="text-xs text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Activo
                        </label>
                    </div>
                {/if}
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

{#if deletingLevel}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (deletingLevel = null)}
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
                    <h3 class="text-sm font-bold">Eliminar Nivel Educativo</h3>
                </div>
                <button type="button" onclick={() => (deletingLevel = null)}>
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <div class="p-5 text-xs">
                <p>
                    ¿Eliminar el nivel <strong>{deletingLevel.name}</strong>?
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
                        onclick={() => (deletingLevel = null)}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c]"
                    >
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}
