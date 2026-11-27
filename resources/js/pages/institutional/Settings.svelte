<script module lang="ts">
    import institutionalRoutes from '@/routes/institutional';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión Institucional',
                href: institutionalRoutes.dashboard(),
            },
            {
                title: 'Datos del Colegio',
                href: institutionalRoutes.settings.edit(),
            },
        ],
    };
</script>

<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { router, useForm } from '@inertiajs/svelte';
    import Building2 from '@lucide/svelte/icons/building-2';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Landmark from '@lucide/svelte/icons/landmark';
    import Save from '@lucide/svelte/icons/save';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import Upload from '@lucide/svelte/icons/upload';
    import AppHead from '@/components/AppHead.svelte';
    import { toUrl } from '@/lib/utils';
    import type { Institution } from '@/types/institutional';

    let {
        institution,
    }: {
        institution: Institution;
    } = $props();

    const form = useForm(() => ({
        name: institution.name || '',
        trade_name: institution.trade_name || '',
        modular_code: institution.modular_code || '',
        local_code: institution.local_code || '',
        ruc: institution.ruc || '',
        country: institution.country || 'Perú',
        department: institution.department || '',
        province: institution.province || '',
        district: institution.district || '',
        address: institution.address || '',
        reference: institution.reference || '',
        phone: institution.phone || '',
        email: institution.email || '',
        website: institution.website || '',
        entry_tolerance_minutes: institution.entry_tolerance_minutes ?? 10,
        early_exit_tolerance_minutes: institution.early_exit_tolerance_minutes ?? 15,
        unclosed_departure_policy: institution.unclosed_departure_policy || 'AUTO_RESOLVE_NEXT_DAY_ENTRY',
        logo: null as File | null,
    }));

    let logoPreview = $state<string | null>(institution.logo_url || null);
    let isDeletingLogo = $state<boolean>(false);

    function handleLogoChange(e: Event) {
        const input = e.target as HTMLInputElement;
        const file = input.files?.[0];
        if (file) {
            form.logo = file;
            logoPreview = URL.createObjectURL(file);
        }
    }

    function removeSelectedLogo() {
        form.logo = null;
        logoPreview = institution.logo_url || null;
    }

    function deleteStoredLogo() {
        if (!confirm('¿Está seguro de eliminar el logo institucional almacenado?')) return;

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

    function handleSubmit(e: Event) {
        e.preventDefault();
        form.post(toUrl(institutionalRoutes.settings.update()), {
            preserveScroll: true,
            forceFormData: true,
        });
    }
</script>

<AppHead title="Configuración Institucional - Datos del Colegio" />

<div class="space-y-6 max-w-5xl">
    <!-- Header -->
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">
                Configuración Institucional
            </h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Información oficial del colegio, identidad visual, datos de contacto y códigos modulares.
            </p>
        </div>
        <a
            href={toUrl(institutionalRoutes.dashboard())}
            class="text-xs font-semibold text-neutral-600 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white"
        >
            ← Volver al Panel
        </a>
    </div>

    <!-- Main Settings Form -->
    <form onsubmit={handleSubmit} class="space-y-6">
        <!-- Logo & Branding Card -->
        <div class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
            <h2 class="text-base font-bold text-neutral-900 dark:text-white">
                Logo e Identidad Visual
            </h2>
            <p class="text-xs text-neutral-500 dark:text-neutral-400 mb-4">
                El logo será utilizado en credenciales físicas QR, reportes impresos y el encabezado del sistema.
            </p>

            <div class="flex flex-col sm:flex-row items-center gap-6">
                <!-- Preview area -->
                <div class="relative flex h-32 w-32 shrink-0 items-center justify-center rounded-2xl border-2 border-dashed border-neutral-300 bg-neutral-50 p-2 dark:border-neutral-700 dark:bg-neutral-800">
                    {#if logoPreview}
                        <img
                            src={logoPreview}
                            alt="Logo preview"
                            class="h-full w-full object-contain rounded-xl"
                        />
                    {:else}
                        <div class="flex flex-col items-center justify-center text-neutral-400">
                            <Landmark class="h-10 w-10 mb-1" />
                            <span class="text-[10px] font-semibold">Sin logo</span>
                        </div>
                    {/if}
                </div>

                <!-- Upload and removal buttons -->
                <div class="space-y-2 text-center sm:text-left">
                    <div class="flex flex-wrap items-center gap-2">
                        <label
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-neutral-900 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-neutral-800 dark:bg-white dark:text-neutral-950 dark:hover:bg-neutral-100"
                        >
                            <Upload class="h-4 w-4" />
                            <span>{logoPreview ? 'Cambiar Logo' : 'Subir Logo'}</span>
                            <input
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                onchange={handleLogoChange}
                                class="hidden"
                            />
                        </label>

                        {#if form.logo}
                            <button
                                type="button"
                                onclick={removeSelectedLogo}
                                class="rounded-lg border border-neutral-200 px-3 py-2 text-xs font-medium text-neutral-600 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300"
                            >
                                Descartar selección
                            </button>
                        {:else if institution.logo_path}
                            <button
                                type="button"
                                disabled={isDeletingLogo}
                                onclick={deleteStoredLogo}
                                class="inline-flex items-center gap-1 rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:border-rose-900 dark:text-rose-400"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                                <span>Eliminar Logo</span>
                            </button>
                        {/if}
                    </div>

                    <p class="text-[11px] text-neutral-400">
                        Formatos recomendados: PNG, JPG o WEBP con fondo transparente. Tamaño máximo: 2MB.
                    </p>
                    {#if form.errors.logo}
                        <p class="text-xs text-rose-600 font-medium">{form.errors.logo}</p>
                    {/if}
                </div>
            </div>
        </div>

        <!-- General Data Card -->
        <div class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
            <h2 class="text-base font-bold text-neutral-900 dark:text-white mb-4">
                Datos Generales y Oficiales
            </h2>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <!-- Nombre Institucional -->
                <div class="sm:col-span-2">
                    <label for="inst-name" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Nombre Oficial de la Institución <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="inst-name"
                        type="text"
                        bind:value={form.name}
                        placeholder="Ej: I.E. Los Álamos del Saber"
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        required
                    />
                    {#if form.errors.name}
                        <p class="mt-1 text-xs text-rose-600 font-medium">{form.errors.name}</p>
                    {/if}
                </div>

                <!-- Nombre Comercial -->
                <div>
                    <label for="inst-trade" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Nombre Comercial / Abreviado
                    </label>
                    <input
                        id="inst-trade"
                        type="text"
                        bind:value={form.trade_name}
                        placeholder="Ej: Colegio Los Álamos"
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <!-- RUC -->
                <div>
                    <label for="inst-ruc" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        RUC (11 dígitos)
                    </label>
                    <input
                        id="inst-ruc"
                        type="text"
                        maxlength="11"
                        bind:value={form.ruc}
                        placeholder="20491823901"
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs font-mono text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                    {#if form.errors.ruc}
                        <p class="mt-1 text-xs text-rose-600 font-medium">{form.errors.ruc}</p>
                    {/if}
                </div>

                <!-- Código Modular -->
                <div>
                    <label for="inst-modular" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Código Modular (MINEDU)
                    </label>
                    <input
                        id="inst-modular"
                        type="text"
                        bind:value={form.modular_code}
                        placeholder="0482910"
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs font-mono text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <!-- Código de Local -->
                <div>
                    <label for="inst-local" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Código de Local
                    </label>
                    <input
                        id="inst-local"
                        type="text"
                        bind:value={form.local_code}
                        placeholder="120934"
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs font-mono text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>
            </div>
        </div>

        <!-- Location & Contact Card -->
        <div class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
            <h2 class="text-base font-bold text-neutral-900 dark:text-white mb-4">
                Ubicación y Canales de Contacto
            </h2>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <!-- Dirección -->
                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="inst-address" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Dirección Principal <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="inst-address"
                        type="text"
                        bind:value={form.address}
                        placeholder="Av. Los Álamos 123"
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        required
                    />
                </div>

                <!-- País -->
                <div>
                    <label for="inst-country" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        País <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="inst-country"
                        type="text"
                        bind:value={form.country}
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-neutral-100 px-3 py-2 text-xs text-neutral-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-400"
                        readonly
                    />
                </div>

                <!-- Departamento -->
                <div>
                    <label for="inst-dept" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Departamento
                    </label>
                    <input
                        id="inst-dept"
                        type="text"
                        bind:value={form.department}
                        placeholder="Lima"
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <!-- Provincia -->
                <div>
                    <label for="inst-prov" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Provincia
                    </label>
                    <input
                        id="inst-prov"
                        type="text"
                        bind:value={form.province}
                        placeholder="Lima"
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <!-- Distrito -->
                <div>
                    <label for="inst-dist" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Distrito
                    </label>
                    <input
                        id="inst-dist"
                        type="text"
                        bind:value={form.district}
                        placeholder="Miraflores"
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <!-- Referencia -->
                <div>
                    <label for="inst-ref" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Referencia
                    </label>
                    <input
                        id="inst-ref"
                        type="text"
                        bind:value={form.reference}
                        placeholder="Frente al parque central"
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <!-- Teléfono -->
                <div>
                    <label for="inst-phone" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Teléfono de Contacto
                    </label>
                    <input
                        id="inst-phone"
                        type="text"
                        bind:value={form.phone}
                        placeholder="(01) 445-8920"
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <!-- Email -->
                <div>
                    <label for="inst-email" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Correo Institucional
                    </label>
                    <input
                        id="inst-email"
                        type="email"
                        bind:value={form.email}
                        placeholder="direccion@colegio.edu.pe"
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <!-- Website -->
                <div class="sm:col-span-2">
                    <label for="inst-website" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Sitio Web Oficial
                    </label>
                    <input
                        id="inst-website"
                        type="url"
                        bind:value={form.website}
                        placeholder="https://losalamos.edu.pe"
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>
            </div>
        </div>

        <!-- Tolerance & Attendance Rules Card -->
        <div class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
            <div class="mb-4">
                <h2 class="text-base font-bold text-neutral-900 dark:text-white">
                    Reglas de Tolerancia Horaria y Cierre de Asistencia
                </h2>
                <p class="text-xs text-neutral-500 dark:text-neutral-400">
                    Configura los márgenes de puntualidad y el comportamiento automático ante salidas escolares no registradas.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <!-- Tolerancia de Ingreso -->
                <div>
                    <label for="inst-entry-tolerance" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Tolerancia de Ingreso (Minutos) <span class="text-rose-500">*</span>
                    </label>
                    <div class="mt-1 flex items-center gap-2">
                        <input
                            id="inst-entry-tolerance"
                            type="number"
                            min="0"
                            max="120"
                            bind:value={form.entry_tolerance_minutes}
                            class="w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            required
                        />
                        <span class="text-xs text-neutral-500 font-medium">min</span>
                    </div>
                    <p class="mt-1 text-[11px] text-neutral-500">Minutos de gracia tras el inicio del turno antes de marcar tardanza.</p>
                </div>

                <!-- Tolerancia de Salida Anticipada -->
                <div>
                    <label for="inst-exit-tolerance" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Anticipación de Salida (Minutos) <span class="text-rose-500">*</span>
                    </label>
                    <div class="mt-1 flex items-center gap-2">
                        <input
                            id="inst-exit-tolerance"
                            type="number"
                            min="0"
                            max="120"
                            bind:value={form.early_exit_tolerance_minutes}
                            class="w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            required
                        />
                        <span class="text-xs text-neutral-500 font-medium">min</span>
                    </div>
                    <p class="mt-1 text-[11px] text-neutral-500">Margen permitido antes del fin del turno para considerar salida anticipada.</p>
                </div>

                <!-- Política de Salidas sin Registro -->
                <div>
                    <label for="inst-policy" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Política de Salidas Omitidas <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="inst-policy"
                        bind:value={form.unclosed_departure_policy}
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    >
                        <option value="AUTO_RESOLVE_NEXT_DAY_ENTRY">Auto-resolver al registrar ingreso al día siguiente</option>
                        <option value="AUTO_CLOSE_END_OF_SHIFT">Cierre automático al fin del turno escolar (23:00 hrs)</option>
                        <option value="FLAG_OMITTED_FOR_INSPECTION">Marcar como salida omitida para revisión de Inspectoría</option>
                    </select>
                    <p class="mt-1 text-[11px] text-neutral-500">Acción a tomar si un alumno entra pero no registra salida.</p>
                </div>
            </div>
        </div>

        <!-- Submit Bar -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <button
                type="submit"
                disabled={form.processing}
                class="inline-flex items-center gap-2 rounded-xl bg-neutral-900 px-6 py-2.5 text-xs font-bold text-white shadow-md hover:bg-neutral-800 disabled:opacity-50 dark:bg-white dark:text-neutral-950 dark:hover:bg-neutral-100"
            >
                <Save class="h-4 w-4" />
                <span>{form.processing ? 'Guardando...' : 'Guardar Cambios Institucionales'}</span>
            </button>
        </div>
    </form>
</div>
