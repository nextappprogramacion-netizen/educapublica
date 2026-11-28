<script lang="ts">
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Clock from '@lucide/svelte/icons/clock';
    import LogIn from '@lucide/svelte/icons/log-in';
    import LogOut from '@lucide/svelte/icons/log-out';
    import User from '@lucide/svelte/icons/user';
    import type { ScanApiResponse } from '@/types/attendance';

    let {
        lastResult = null,
    }: {
        lastResult: ScanApiResponse | null;
    } = $props();

    const data = $derived(lastResult?.data);
</script>

{#if !lastResult}
    <!-- Empty State -->
    <div
        class="flex flex-col items-center justify-center border border-dashed border-[#ced4da] bg-white px-6 py-14 text-center dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div
            class="mb-3 flex size-14 items-center justify-center border border-[#dee2e6] bg-[#f8f9fa] text-[#6c757d] dark:border-neutral-700 dark:bg-neutral-800"
        >
            <User class="size-7" />
        </div>
        <h3 class="text-[15px] font-semibold text-[#212529] dark:text-neutral-200">
            Esperando lectura de credencial QR
        </h3>
        <p class="mt-1 max-w-md text-[12px] text-[#6c757d] dark:text-neutral-400">
            Escanee el código QR del carnet con el lector físico o ingrese el token manualmente para registrar el movimiento en el punto de control.
        </p>
    </div>
{:else if lastResult.success && !lastResult.is_duplicate}
    <!-- Success Entry / Exit Banner -->
    <div
        class="border border-[#dee2e6] border-l-4 bg-white p-5 dark:border-neutral-800 dark:bg-neutral-900 {lastResult
            .data?.event_type === 'ENTRY'
            ? 'border-l-[#00A09D]'
            : 'border-l-[#714B67]'}"
    >
        <div class="flex flex-col items-start gap-5 sm:flex-row sm:items-center">
            <!-- Student Photo or Fallback Avatar -->
            <div class="relative shrink-0">
                <div
                    class="size-24 overflow-hidden border border-[#ced4da] bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800"
                >
                    {#if data?.photo_url}
                        <img
                            src={data.photo_url}
                            alt={data.full_name || 'Alumno'}
                            class="size-full object-cover"
                        />
                    {:else}
                        <div class="flex size-full items-center justify-center text-[#6c757d]">
                            <User class="size-10" />
                        </div>
                    {/if}
                </div>

                <!-- Status corner badge -->
                <div
                    class="absolute -bottom-1.5 -right-1.5 flex size-7 items-center justify-center text-white {data?.event_type ===
                    'ENTRY'
                        ? 'bg-[#00A09D]'
                        : 'bg-[#714B67]'}"
                >
                    {#if data?.event_type === 'ENTRY'}
                        <LogIn class="size-3.5" />
                    {:else}
                        <LogOut class="size-3.5" />
                    {/if}
                </div>
            </div>

            <!-- Student Info & Movement details -->
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-white {data?.event_type ===
                        'ENTRY'
                            ? 'bg-[#00A09D]'
                            : 'bg-[#714B67]'}"
                    >
                        <CheckCircle2 class="size-3.5" />
                        {data?.event_label ||
                            (data?.event_type === 'ENTRY'
                                ? 'Ingreso Registrado'
                                : 'Salida Registrada')}
                    </span>

                    {#if data?.schedule_status}
                        <span
                            class="inline-flex items-center gap-1 border px-2 py-0.5 text-[11px] font-bold uppercase {data.schedule_status ===
                            'TARDY'
                                ? 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300'
                                : data.schedule_status === 'EARLY_DEPARTURE'
                                  ? 'border-orange-300 bg-orange-50 text-orange-800 dark:border-orange-800 dark:bg-orange-950/60 dark:text-orange-300'
                                  : data.schedule_status === 'EXTRAORDINARY'
                                    ? 'border-[#714B67]/40 bg-purple-50 text-[#714B67] dark:border-purple-800 dark:bg-purple-950/60 dark:text-purple-300'
                                    : 'border-[#00A09D]/40 bg-[#e6f6f5] text-[#007a78] dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300'}"
                        >
                            {#if data.schedule_status === 'TARDY'}
                                <Clock class="size-3" />
                                Tardanza (+{data.minutes_late} min)
                            {:else if data.schedule_status === 'EARLY_DEPARTURE'}
                                Salida Anticipada
                            {:else if data.schedule_status === 'EXTRAORDINARY'}
                                Día No Lectivo
                            {:else}
                                Puntual
                            {/if}
                        </span>
                    {/if}

                    <span class="font-mono text-[12px] font-medium text-[#6c757d]">
                        {data?.occurred_at_lima || 'Ahora'}
                    </span>

                    {#if data?.gate_name}
                        <span
                            class="border border-[#dee2e6] bg-[#f8f9fa] px-2 py-0.5 text-[11px] text-[#4c4c4c] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                        >
                            {data.gate_name}
                        </span>
                    {/if}
                </div>

                <h2
                    class="mt-2 text-xl font-bold tracking-tight text-[#212529] sm:text-2xl dark:text-white"
                >
                    {data?.full_name}
                </h2>

                <div
                    class="mt-1 flex flex-wrap items-center gap-2.5 text-[13px] text-[#4c4c4c] dark:text-neutral-300"
                >
                    <span class="font-mono font-semibold text-[#212529] dark:text-white">
                        Cód: {data?.student_code}
                    </span>
                    {#if data?.classroom_name}
                        <span class="text-[#ced4da]">|</span>
                        <span>{data.classroom_name}</span>
                    {/if}
                    {#if data?.educational_level}
                        <span class="text-[#ced4da]">|</span>
                        <span class="text-[#6c757d]">{data.educational_level}</span>
                    {/if}
                </div>

                <div class="mt-2.5 text-[12px] font-medium text-[#6c757d]">
                    Estado actual:
                    <span
                        class="font-bold uppercase {data?.current_status === 'INSIDE'
                            ? 'text-[#00A09D]'
                            : 'text-[#714B67] dark:text-purple-300'}"
                    >
                        {data?.current_status === 'INSIDE'
                            ? 'Dentro de la institución'
                            : 'Fuera de la institución'}
                    </span>
                </div>
            </div>
        </div>
    </div>
{:else if lastResult.is_duplicate}
    <!-- Duplicate Warning Banner -->
    <div
        class="border border-amber-300 border-l-4 border-l-amber-600 bg-amber-50 p-5 dark:border-amber-800 dark:bg-amber-950/40"
    >
        <div class="flex items-start gap-4">
            <div
                class="flex size-10 shrink-0 items-center justify-center bg-amber-600 text-white"
            >
                <AlertTriangle class="size-5" />
            </div>
            <div class="flex-1">
                <div class="flex items-center gap-2">
                    <span
                        class="bg-amber-600 px-2 py-0.5 text-[11px] font-bold uppercase text-white"
                    >
                        Movimiento Duplicado
                    </span>
                    <span class="text-[12px] text-amber-800 dark:text-amber-300">
                        Idempotencia verificada
                    </span>
                </div>
                <h4 class="mt-1.5 text-[15px] font-semibold text-amber-950 dark:text-amber-200">
                    {lastResult.message}
                </h4>
                {#if data?.full_name}
                    <p class="mt-1 text-[12px] text-amber-900 dark:text-amber-300">
                        Alumno: <strong>{data.full_name}</strong> (Cód: {data.student_code})
                    </p>
                {/if}
            </div>
        </div>
    </div>
{:else}
    <!-- Rejection Error Banner -->
    <div
        class="border border-rose-300 border-l-4 border-l-rose-600 bg-rose-50 p-5 dark:border-rose-900 dark:bg-rose-950/40"
    >
        <div class="flex items-start gap-4">
            <div
                class="flex size-10 shrink-0 items-center justify-center bg-rose-600 text-white"
            >
                <AlertCircle class="size-5" />
            </div>
            <div class="flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="bg-rose-600 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider text-white"
                    >
                        Movimiento Rechazado
                    </span>
                    {#if lastResult.reject_reason}
                        <span class="font-mono text-[11px] font-semibold text-rose-700 dark:text-rose-400">
                            [{lastResult.reject_reason}]
                        </span>
                    {/if}
                </div>

                <h4 class="mt-1.5 text-[15px] font-semibold text-rose-950 dark:text-rose-200">
                    {lastResult.message}
                </h4>

                {#if data?.full_name}
                    <div
                        class="mt-3 flex items-center gap-3 border border-rose-200 bg-white p-2.5 text-[12px] dark:border-rose-900/50 dark:bg-neutral-900"
                    >
                        {#if data.photo_url}
                            <img
                                src={data.photo_url}
                                alt=""
                                class="size-9 border border-[#dee2e6] object-cover"
                            />
                        {/if}
                        <div>
                            <p class="font-semibold text-[#212529] dark:text-white">
                                {data.full_name}
                            </p>
                            <p class="text-[#6c757d] dark:text-neutral-400">
                                Cód: {data.student_code}{data.classroom_name
                                    ? ` • ${data.classroom_name}`
                                    : ''}
                            </p>
                        </div>
                    </div>
                {/if}
            </div>
        </div>
    </div>
{/if}
