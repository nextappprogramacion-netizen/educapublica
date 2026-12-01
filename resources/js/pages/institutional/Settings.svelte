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

<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { page, router, useForm } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import Building2 from '@lucide/svelte/icons/building-2';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Clock from '@lucide/svelte/icons/clock';
    import Landmark from '@lucide/svelte/icons/landmark';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import Upload from '@lucide/svelte/icons/upload';
    import AppHead from '@/components/AppHead.svelte';
    import { toUrl } from '@/lib/utils';
    import type {
        Institution,
        UnclosedDeparturePolicy,
    } from '@/types/institutional';

    let {
        institution,
        canManage = true,
    }: {
        institution: Institution;
        canManage?: boolean;
    } = $props();

    type NotebookTab = 'general' | 'location' | 'attendance';
    let activeNotebook = $state<NotebookTab>('general');

    const pageError = $derived(
        (page.props.errors as Record<string, string> | undefined)?.error ?? null,
    );

    const form = useForm(() => ({
        name: (institution.name || '').toUpperCase(),
        trade_name: (institution.trade_name || '').toUpperCase(),
        modular_code: (institution.modular_code || '').toUpperCase(),
        local_code: (institution.local_code || '').toUpperCase(),
        ruc: (institution.ruc || '').toUpperCase(),
        country: (institution.country || 'PERÚ').toUpperCase(),
        department: (institution.department || '').toUpperCase(),
        province: (institution.province || '').toUpperCase(),
        district: (institution.district || '').toUpperCase(),
        address: (institution.address || '').toUpperCase(),
        reference: (institution.reference || '').toUpperCase(),
        phone: (institution.phone || '').toUpperCase(),
        email: (institution.email || '').toLowerCase(),
        website: institution.website || '',
        entry_tolerance_minutes: institution.entry_tolerance_minutes ?? 10,
        early_exit_tolerance_minutes:
            institution.early_exit_tolerance_minutes ?? 15,
        unclosed_departure_policy: (institution.unclosed_departure_policy ||
            'AUTO_RESOLVE_NEXT_DAY_ENTRY') as UnclosedDeparturePolicy,
        logo: null as File | null,
        reason: '',
    }));

    let logoPreview = $state<string | null>(institution.logo_url || null);
    let objectUrl = $state<string | null>(null);
    let fileInputEl = $state<HTMLInputElement | null>(null);
    let isDeletingLogo = $state<boolean>(false);

    $effect(() => {
        if (!form.logo) {
            logoPreview = institution.logo_url || null;
        }
    });

    const policyOptions: Array<{
        value: UnclosedDeparturePolicy;
        title: string;
        description: string;
    }> = [
        {
            value: 'AUTO_RESOLVE_NEXT_DAY_ENTRY',
            title: 'Auto-resolver al ingreso del día siguiente',
            description:
                'Regulariza la jornada pendiente automáticamente al registrar el siguiente ingreso.',
        },
        {
            value: 'AUTO_CLOSE_END_OF_SHIFT',
            title: 'Cierre automático al finalizar el turno',
            description:
                'Cierra las asistencias abiertas al final del día usando la hora de salida del turno.',
        },
        {
            value: 'FLAG_OMITTED_FOR_INSPECTION',
            title: 'Marcar salida omitida para Inspectoría',
            description:
                'Deja el registro observado en incidencias para verificación manual.',
        },
    ];

    const rucValid = $derived(/^(10|20)[0-9]{9}$/.test((form.ruc || '').trim()));

    const profilePercent = $derived.by(() => {
        const checks = [
            Boolean(form.name?.trim()),
            Boolean(logoPreview),
            rucValid,
            Boolean(form.modular_code?.trim()),
            Boolean(form.local_code?.trim()),
            Boolean(form.address?.trim()),
            Boolean(form.district?.trim()),
            Boolean(form.phone?.trim()),
            Boolean(form.email?.trim()),
        ];
        return Math.round((checks.filter(Boolean).length / checks.length) * 100);
    });

    function handleLogoChange(e: Event) {
        const file = (e.target as HTMLInputElement).files?.[0];
        if (!file) return;
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = URL.createObjectURL(file);
        form.logo = file;
        logoPreview = objectUrl;
    }

    function deleteStoredLogo() {
        isDeletingLogo = true;
        router.delete(toUrl(institutionalRoutes.settings.logo.delete()), {
            preserveScroll: true,
            onSuccess: () => {
                logoPreview = null;
                form.logo = null;
            },
            onFinish: () => {
                isDeletingLogo = false;
            },
        });
    }

    function discardChanges() {
        form.reset();
        form.clearErrors();
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
        logoPreview = institution.logo_url || null;
        if (fileInputEl) fileInputEl.value = '';
    }

    function handleSubmit(e: Event) {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            name: data.name.trim().toUpperCase(),
            trade_name: data.trade_name.trim().toUpperCase(),
            modular_code: data.modular_code.trim().toUpperCase(),
            local_code: data.local_code.trim().toUpperCase(),
            ruc: data.ruc.trim().toUpperCase(),
            country: data.country.trim().toUpperCase(),
            department: data.department.trim().toUpperCase(),
            province: data.province.trim().toUpperCase(),
            district: data.district.trim().toUpperCase(),
            address: data.address.trim().toUpperCase(),
            reference: data.reference.trim().toUpperCase(),
            phone: data.phone.trim().toUpperCase(),
            email: data.email.trim().toLowerCase(),
            reason: data.reason.trim().toUpperCase(),
        }));
        form.post(toUrl(institutionalRoutes.settings.update()), {
            preserveScroll: true,
            forceFormData: true,
        });
    }
</script>

<AppHead title="Configuración Institucional - {institution.name}" />

<form
    onsubmit={handleSubmit}
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f0f2f5] dark:bg-neutral-950"
>
    <!-- Odoo 13 Form Control Panel + Statusbar (o_form_statusbar) -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div
            class="flex flex-wrap items-center justify-between gap-3"
        >
            <div class="flex items-center gap-2">
                {#if canManage}
                    <button
                        type="submit"
                        disabled={form.processing}
                        class="bg-[#00A09D] px-3.5 py-1.5 text-xs font-semibold uppercase tracking-wide text-white hover:bg-[#008784] disabled:opacity-60"
                    >
                        {form.processing ? 'Guardando...' : 'Guardar'}
                    </button>
                    <button
                        type="button"
                        onclick={discardChanges}
                        disabled={form.processing}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        Descartar
                    </button>
                {:else}
                    <span
                        class="border border-[#ced4da] bg-[#f8f9fa] px-3 py-1 text-xs font-medium text-[#6c757d] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                    >
                        Modo solo lectura
                    </span>
                {/if}
            </div>

            <!-- Odoo Statusbar Pipeline -->
            <div
                class="inline-flex items-center overflow-hidden border border-[#dee2e6] text-[11px] font-semibold uppercase dark:border-neutral-700"
            >
                <span
                    class="bg-[#f8f9fa] px-3 py-1 text-[#6c757d] dark:bg-neutral-800 dark:text-neutral-400"
                >
                    Borrador
                </span>
                <span
                    class="border-l border-[#dee2e6] bg-[#714B67] px-3 py-1 text-white dark:border-neutral-700"
                >
                    {institution.is_active ? 'Activa' : 'Inactiva'}
                </span>
            </div>
        </div>
    </div>

    {#if pageError}
        <div
            role="alert"
            class="flex items-center gap-2 border-b border-rose-200 bg-rose-50 px-4 py-2.5 text-xs text-rose-800 md:px-6"
        >
            <AlertCircle class="h-4 w-4 text-rose-600" />
            <span>{pageError}</span>
        </div>
    {/if}

    <!-- Odoo 13 Centered Paper Form Sheet (o_form_sheet) -->
    <div class="min-h-0 flex-1 overflow-y-auto">
        <div class="mx-auto my-5 w-full max-w-5xl px-3 md:px-6">
        <div
            class="border border-[#dee2e6] bg-white shadow-[0_1px_4px_rgba(0,0,0,0.08)] dark:border-neutral-800 dark:bg-neutral-900"
        >
            <!-- Smart Stat Buttons Row (oe_button_box) -->
            <div
                class="flex flex-wrap justify-end border-b border-[#dee2e6] dark:border-neutral-800"
            >
                <div
                    class="flex items-center gap-2.5 border-l border-[#dee2e6] px-4 py-2.5 dark:border-neutral-800"
                >
                    <CheckCircle2 class="h-5 w-5 text-[#714B67]" />
                    <div class="leading-tight">
                        <p class="text-sm font-bold text-[#212529] dark:text-white">
                            {profilePercent}%
                        </p>
                        <p class="text-[11px] text-[#6c757d]">Perfil</p>
                    </div>
                </div>
                <div
                    class="flex items-center gap-2.5 border-l border-[#dee2e6] px-4 py-2.5 dark:border-neutral-800"
                >
                    <Clock class="h-5 w-5 text-[#714B67]" />
                    <div class="leading-tight">
                        <p class="text-sm font-bold text-[#212529] dark:text-white">
                            {form.entry_tolerance_minutes} min
                        </p>
                        <p class="text-[11px] text-[#6c757d]">Tolerancia</p>
                    </div>
                </div>
                <div
                    class="flex items-center gap-2.5 border-l border-[#dee2e6] px-4 py-2.5 dark:border-neutral-800"
                >
                    <ShieldCheck class="h-5 w-5 text-[#00A09D]" />
                    <div class="leading-tight">
                        <p class="text-sm font-bold text-[#212529] dark:text-white">
                            {rucValid ? 'Válido' : 'Pendiente'}
                        </p>
                        <p class="text-[11px] text-[#6c757d]">RUC SUNAT</p>
                    </div>
                </div>
            </div>

            <!-- Sheet Body -->
            <div class="p-6 md:p-8">
                <!-- Top Title + Avatar/Logo (oe_title + oe_avatar) -->
                <div
                    class="flex flex-col-reverse gap-5 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div class="flex-1 space-y-2">
                        <label
                            for="inst-name"
                            class="block text-[11px] font-bold uppercase tracking-wide text-[#714B67]"
                        >
                            Institución Educativa
                        </label>
                        <input
                            id="inst-name"
                            type="text"
                            required
                            bind:value={form.name}
                            oninput={(e) =>
                                (form.name = e.currentTarget.value.toUpperCase())}
                            placeholder="NOMBRE OFICIAL DE LA INSTITUCIÓN"
                            class="w-full border-0 border-b border-[#ced4da] bg-transparent pb-1 text-2xl font-bold uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:text-white"
                        />
                        {#if form.errors.name}
                            <p class="text-xs text-rose-600">
                                {form.errors.name}
                            </p>
                        {/if}
                        <input
                            type="text"
                            bind:value={form.trade_name}
                            oninput={(e) =>
                                (form.trade_name = e.currentTarget.value.toUpperCase())}
                            placeholder="NOMBRE COMERCIAL O LEMA INSTITUCIONAL..."
                            class="w-full border-0 border-b border-transparent bg-transparent py-0.5 text-sm uppercase text-[#6c757d] focus:border-[#00A09D] focus:outline-none dark:text-neutral-400"
                        />
                    </div>

                    <!-- Odoo Avatar Upload Box -->
                    <div class="flex flex-col items-center gap-1.5">
                        <div
                            class="relative flex h-24 w-24 items-center justify-center overflow-hidden border border-[#ced4da] bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            {#if logoPreview}
                                <img
                                    src={logoPreview}
                                    alt="Logo institucional"
                                    class="h-full w-full object-contain p-1.5"
                                />
                            {:else}
                                <Landmark class="h-10 w-10 text-[#adb5bd]" />
                            {/if}
                        </div>
                        {#if canManage}
                            <div class="flex items-center gap-1.5">
                                <input
                                    bind:this={fileInputEl}
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    onchange={handleLogoChange}
                                    class="hidden"
                                />
                                <button
                                    type="button"
                                    onclick={() => fileInputEl?.click()}
                                    class="inline-flex items-center gap-1 border border-[#ced4da] bg-white px-2 py-0.5 text-[11px] font-medium text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                >
                                    <Upload class="h-3 w-3" />
                                    <span>Logo</span>
                                </button>
                                {#if institution.logo_url}
                                    <button
                                        type="button"
                                        disabled={isDeletingLogo}
                                        onclick={deleteStoredLogo}
                                        title="Eliminar logo"
                                        class="border border-[#ced4da] bg-white p-1 text-rose-600 hover:bg-rose-50 dark:border-neutral-700 dark:bg-neutral-800"
                                    >
                                        <Trash2 class="h-3 w-3" />
                                    </button>
                                {/if}
                            </div>
                        {/if}
                    </div>
                </div>

                <!-- 2-Column Odoo Key-Value Group (o_group) -->
                <div
                    class="mt-6 grid grid-cols-1 gap-x-10 gap-y-3 border-t border-[#eceef0] pt-5 md:grid-cols-2 dark:border-neutral-800"
                >
                    <div class="space-y-2.5">
                        <div class="grid grid-cols-12 items-center gap-2">
                            <label
                                for="inst-ruc"
                                class="col-span-5 text-xs font-bold text-[#4c4c4c] dark:text-neutral-300"
                            >
                                RUC
                            </label>
                            <div class="col-span-7">
                                <input
                                    id="inst-ruc"
                                    type="text"
                                    maxlength="11"
                                    bind:value={form.ruc}
                                    oninput={(e) =>
                                        (form.ruc = e.currentTarget.value.toUpperCase())}
                                    class="w-full border-0 border-b border-[#ced4da] bg-transparent py-1 font-mono text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700"
                                />
                                {#if form.errors.ruc}
                                    <p class="mt-0.5 text-[11px] text-rose-600">
                                        {form.errors.ruc}
                                    </p>
                                {/if}
                            </div>
                        </div>

                        <div class="grid grid-cols-12 items-center gap-2">
                            <label
                                for="inst-modular"
                                class="col-span-5 text-xs font-bold text-[#4c4c4c] dark:text-neutral-300"
                            >
                                Código Modular
                            </label>
                            <div class="col-span-7">
                                <input
                                    id="inst-modular"
                                    type="text"
                                    bind:value={form.modular_code}
                                    oninput={(e) =>
                                        (form.modular_code =
                                            e.currentTarget.value.toUpperCase())}
                                    class="w-full border-0 border-b border-[#ced4da] bg-transparent py-1 font-mono text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-12 items-center gap-2">
                            <label
                                for="inst-local"
                                class="col-span-5 text-xs font-bold text-[#4c4c4c] dark:text-neutral-300"
                            >
                                Código de Local
                            </label>
                            <div class="col-span-7">
                                <input
                                    id="inst-local"
                                    type="text"
                                    bind:value={form.local_code}
                                    oninput={(e) =>
                                        (form.local_code =
                                            e.currentTarget.value.toUpperCase())}
                                    class="w-full border-0 border-b border-[#ced4da] bg-transparent py-1 font-mono text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <div class="grid grid-cols-12 items-center gap-2">
                            <label
                                for="inst-phone"
                                class="col-span-5 text-xs font-bold text-[#4c4c4c] dark:text-neutral-300"
                            >
                                Teléfono
                            </label>
                            <div class="col-span-7">
                                <input
                                    id="inst-phone"
                                    type="text"
                                    bind:value={form.phone}
                                    oninput={(e) =>
                                        (form.phone = e.currentTarget.value.toUpperCase())}
                                    class="w-full border-0 border-b border-[#ced4da] bg-transparent py-1 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-12 items-center gap-2">
                            <label
                                for="inst-email"
                                class="col-span-5 text-xs font-bold text-[#4c4c4c] dark:text-neutral-300"
                            >
                                Correo Electrónico
                            </label>
                            <div class="col-span-7">
                                <input
                                    id="inst-email"
                                    type="email"
                                    bind:value={form.email}
                                    class="w-full border-0 border-b border-[#ced4da] bg-transparent py-1 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-12 items-center gap-2">
                            <label
                                for="inst-web"
                                class="col-span-5 text-xs font-bold text-[#4c4c4c] dark:text-neutral-300"
                            >
                                Sitio Web
                            </label>
                            <div class="col-span-7">
                                <input
                                    id="inst-web"
                                    type="url"
                                    bind:value={form.website}
                                    placeholder="https://..."
                                    class="w-full border-0 border-b border-[#ced4da] bg-transparent py-1 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Odoo Notebook (o_notebook) -->
                <div class="mt-8">
                    <div
                        role="tablist"
                        class="flex border-b border-[#dee2e6] dark:border-neutral-800"
                    >
                        <button
                            type="button"
                            role="tab"
                            aria-selected={activeNotebook === 'general'}
                            onclick={() => (activeNotebook = 'general')}
                            class="odoo-sheet-tab px-4 py-2 text-xs font-medium"
                        >
                            Dirección y Ubicación
                        </button>
                        <button
                            type="button"
                            role="tab"
                            aria-selected={activeNotebook === 'attendance'}
                            onclick={() => (activeNotebook = 'attendance')}
                            class="odoo-sheet-tab px-4 py-2 text-xs font-medium"
                        >
                            Asistencia y Tolerancias
                        </button>
                    </div>

                    <div class="pt-5">
                        {#if activeNotebook === 'general'}
                            <div
                                class="grid grid-cols-1 gap-x-10 gap-y-3 md:grid-cols-2"
                            >
                                <div class="space-y-2.5">
                                    <div>
                                        <label
                                            for="inst-address"
                                            class="block text-xs font-bold text-[#4c4c4c] dark:text-neutral-300"
                                        >
                                            Dirección Principal *
                                        </label>
                                        <input
                                            id="inst-address"
                                            type="text"
                                            required
                                            bind:value={form.address}
                                            oninput={(e) =>
                                                (form.address =
                                                    e.currentTarget.value.toUpperCase())}
                                            class="mt-1 w-full border-0 border-b border-[#ced4da] bg-transparent py-1 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            for="inst-ref"
                                            class="block text-xs font-bold text-[#4c4c4c] dark:text-neutral-300"
                                        >
                                            Referencia
                                        </label>
                                        <input
                                            id="inst-ref"
                                            type="text"
                                            bind:value={form.reference}
                                            oninput={(e) =>
                                                (form.reference =
                                                    e.currentTarget.value.toUpperCase())}
                                            class="mt-1 w-full border-0 border-b border-[#ced4da] bg-transparent py-1 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700"
                                        />
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label
                                            for="inst-country"
                                            class="block text-xs font-bold text-[#4c4c4c] dark:text-neutral-300"
                                        >
                                            País *
                                        </label>
                                        <input
                                            id="inst-country"
                                            type="text"
                                            required
                                            bind:value={form.country}
                                            oninput={(e) =>
                                                (form.country =
                                                    e.currentTarget.value.toUpperCase())}
                                            class="mt-1 w-full border-0 border-b border-[#ced4da] bg-transparent py-1 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            for="inst-dept"
                                            class="block text-xs font-bold text-[#4c4c4c] dark:text-neutral-300"
                                        >
                                            Departamento
                                        </label>
                                        <input
                                            id="inst-dept"
                                            type="text"
                                            bind:value={form.department}
                                            oninput={(e) =>
                                                (form.department =
                                                    e.currentTarget.value.toUpperCase())}
                                            class="mt-1 w-full border-0 border-b border-[#ced4da] bg-transparent py-1 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            for="inst-prov"
                                            class="block text-xs font-bold text-[#4c4c4c] dark:text-neutral-300"
                                        >
                                            Provincia
                                        </label>
                                        <input
                                            id="inst-prov"
                                            type="text"
                                            bind:value={form.province}
                                            oninput={(e) =>
                                                (form.province =
                                                    e.currentTarget.value.toUpperCase())}
                                            class="mt-1 w-full border-0 border-b border-[#ced4da] bg-transparent py-1 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            for="inst-dist"
                                            class="block text-xs font-bold text-[#4c4c4c] dark:text-neutral-300"
                                        >
                                            Distrito
                                        </label>
                                        <input
                                            id="inst-dist"
                                            type="text"
                                            bind:value={form.district}
                                            oninput={(e) =>
                                                (form.district =
                                                    e.currentTarget.value.toUpperCase())}
                                            class="mt-1 w-full border-0 border-b border-[#ced4da] bg-transparent py-1 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700"
                                        />
                                    </div>
                                </div>
                            </div>
                        {:else}
                            <div class="space-y-5">
                                <div
                                    class="grid grid-cols-1 gap-4 sm:grid-cols-2"
                                >
                                    <div>
                                        <label
                                            for="inst-entry-tol"
                                            class="block text-xs font-bold text-[#4c4c4c] dark:text-neutral-300"
                                        >
                                            Tolerancia de Ingreso (minutos)
                                        </label>
                                        <input
                                            id="inst-entry-tol"
                                            type="number"
                                            min="0"
                                            max="120"
                                            bind:value={
                                                form.entry_tolerance_minutes
                                            }
                                            class="mt-1 w-full border-0 border-b border-[#ced4da] bg-transparent py-1 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            for="inst-exit-tol"
                                            class="block text-xs font-bold text-[#4c4c4c] dark:text-neutral-300"
                                        >
                                            Anticipación de Salida (minutos)
                                        </label>
                                        <input
                                            id="inst-exit-tol"
                                            type="number"
                                            min="0"
                                            max="120"
                                            bind:value={
                                                form.early_exit_tolerance_minutes
                                            }
                                            class="mt-1 w-full border-0 border-b border-[#ced4da] bg-transparent py-1 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700"
                                        />
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <p
                                        class="text-xs font-bold text-[#4c4c4c] dark:text-neutral-300"
                                    >
                                        Política de Salidas No Registradas
                                    </p>
                                    <div class="space-y-2">
                                        {#each policyOptions as opt (opt.value)}
                                            <label
                                                class="flex cursor-pointer items-start gap-2.5 border p-3 text-xs {form.unclosed_departure_policy ===
                                                opt.value
                                                    ? 'border-[#00A09D] bg-[#e6f6f5]/50 dark:bg-teal-950/30'
                                                    : 'border-[#dee2e6] hover:bg-[#f8f9fa] dark:border-neutral-800'}"
                                            >
                                                <input
                                                    type="radio"
                                                    name="unclosed_departure_policy"
                                                    value={opt.value}
                                                    bind:group={
                                                        form.unclosed_departure_policy
                                                    }
                                                    class="mt-0.5 accent-[#00A09D]"
                                                />
                                                <div>
                                                    <p
                                                        class="font-semibold text-[#212529] dark:text-white"
                                                    >
                                                        {opt.title}
                                                    </p>
                                                    <p
                                                        class="mt-0.5 text-[11px] text-[#6c757d]"
                                                    >
                                                        {opt.description}
                                                    </p>
                                                </div>
                                            </label>
                                        {/each}
                                    </div>
                                </div>
                            </div>
                        {/if}

                        {#if canManage}
                            <div
                                class="mt-6 border-t border-[#eceef0] pt-4 dark:border-neutral-800"
                            >
                                <label
                                    for="inst-reason"
                                    class="block text-xs font-bold text-[#4c4c4c] dark:text-neutral-300"
                                >
                                    Motivo del cambio (opcional, para auditoría)
                                </label>
                                <input
                                    id="inst-reason"
                                    name="reason"
                                    type="text"
                                    bind:value={form.reason}
                                    oninput={(e) =>
                                        (form.reason =
                                            e.currentTarget.value.toUpperCase())}
                                    placeholder="EJ. ACTUALIZACIÓN DE RESOLUCIÓN DIRECTORAL O TOLERANCIA..."
                                    class="mt-1 w-full border-0 border-b border-[#ced4da] bg-transparent py-1 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700"
                                />
                            </div>
                        {/if}
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>
</form>

<style>
    .odoo-sheet-tab {
        color: #6c757d;
        border: 1px solid transparent;
        border-bottom: none;
        border-radius: 0;
        margin-bottom: -1px;
    }

    .odoo-sheet-tab[aria-selected='true'] {
        background: #ffffff;
        color: #212529;
        border-color: #dee2e6;
        border-top: 2px solid #00a09d;
        font-weight: 600;
    }

    :global(.dark) .odoo-sheet-tab[aria-selected='true'] {
        background: #171717;
        color: #ffffff;
        border-color: #262626;
        border-top-color: #00a09d;
    }
</style>
