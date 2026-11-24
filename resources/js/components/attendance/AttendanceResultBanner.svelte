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
    <div class="flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-neutral-200 bg-neutral-50/70 py-16 px-6 text-center dark:border-neutral-800 dark:bg-neutral-900/30">
        <div class="mb-3 flex h-16 w-16 items-center justify-center rounded-full bg-neutral-100 text-neutral-400 dark:bg-neutral-800 dark:text-neutral-500">
            <User class="h-8 w-8" />
        </div>
        <h3 class="text-base font-semibold text-neutral-800 dark:text-neutral-200">
            Esperando lectura de credencial QR
        </h3>
        <p class="mt-1 max-w-sm text-xs text-neutral-500 dark:text-neutral-400">
            Escanee el código QR del carnet con el lector físico o use la cámara para registrar el movimiento en el punto de control.
        </p>
    </div>
{:else if lastResult.success && !lastResult.is_duplicate}
    <!-- Success Entry / Exit Banner -->
    <div class="relative overflow-hidden rounded-2xl border-2 p-5 shadow-lg transition-all duration-300 {lastResult.data?.event_type === 'ENTRY'
        ? 'border-emerald-500 bg-gradient-to-br from-emerald-500/10 via-emerald-500/5 to-white dark:to-neutral-900 shadow-emerald-500/10'
        : 'border-blue-500 bg-gradient-to-br from-blue-500/10 via-blue-500/5 to-white dark:to-neutral-900 shadow-blue-500/10'}">
        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-5">
            <!-- Student Photo or Fallback Avatar -->
            <div class="relative shrink-0">
                {#if data?.photo_url}
                    <img
                        src={data.photo_url}
                        alt={data.full_name || 'Alumno'}
                        class="h-24 w-24 rounded-xl object-cover shadow-sm ring-4 {data.event_type === 'ENTRY' ? 'ring-emerald-500/30' : 'ring-blue-500/30'}"
                    />
                {:else}
                    <div class="flex h-24 w-24 items-center justify-center rounded-xl bg-neutral-200 text-neutral-500 ring-4 {data?.event_type === 'ENTRY' ? 'ring-emerald-500/30' : 'ring-blue-500/30'} dark:bg-neutral-800 dark:text-neutral-400">
                        <User class="h-12 w-12" />
                    </div>
                {/if}

                <!-- Status pill indicator -->
                <div class="absolute -bottom-2 -right-2 flex h-8 w-8 items-center justify-center rounded-full text-white shadow-md {data?.event_type === 'ENTRY' ? 'bg-emerald-600' : 'bg-blue-600'}">
                    {#if data?.event_type === 'ENTRY'}
                        <LogIn class="h-4 w-4" />
                    {:else}
                        <LogOut class="h-4 w-4" />
                    {/if}
                </div>
            </div>

            <!-- Student Info & Movement details -->
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-black uppercase tracking-wider text-white shadow-xs {data?.event_type === 'ENTRY' ? 'bg-emerald-600' : 'bg-blue-600'}">
                        <CheckCircle2 class="h-3.5 w-3.5" />
                        {data?.event_label || (data?.event_type === 'ENTRY' ? 'Ingreso Registrado' : 'Salida Registrada')}
                    </span>

                    {#if data?.schedule_status}
                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-bold border {data?.badge_classes || 'bg-neutral-100 text-neutral-800'}">
                            {#if data.schedule_status === 'TARDY'}
                                <Clock class="h-3.5 w-3.5" />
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

                    <span class="text-xs font-mono font-medium text-neutral-500 dark:text-neutral-400">
                        {data?.occurred_at_lima || 'Ahora'}
                    </span>

                    {#if data?.gate_name}
                        <span class="rounded-md bg-neutral-100 px-2 py-0.5 text-xs text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                            {data.gate_name}
                        </span>
                    {/if}
                </div>

                <h2 class="mt-1.5 text-xl sm:text-2xl font-black text-neutral-900 tracking-tight dark:text-white">
                    {data?.full_name}
                </h2>

                <div class="mt-1 flex flex-wrap items-center gap-3 text-xs sm:text-sm text-neutral-600 dark:text-neutral-300">
                    <span class="font-mono font-bold text-neutral-800 dark:text-neutral-200">
                        Cód: {data?.student_code}
                    </span>
                    {#if data?.classroom_name}
                        <span class="text-neutral-300 dark:text-neutral-700">•</span>
                        <span class="font-medium text-neutral-700 dark:text-neutral-300">
                            {data.classroom_name}
                        </span>
                    {/if}
                    {#if data?.educational_level}
                        <span class="text-neutral-300 dark:text-neutral-700">•</span>
                        <span class="text-neutral-500 dark:text-neutral-400">
                            {data.educational_level}
                        </span>
                    {/if}
                </div>

                <!-- Estado actual del alumno -->
                <div class="mt-2 text-xs font-medium">
                    Estado actual:
                    <span class="font-bold {data?.current_status === 'INSIDE' ? 'text-emerald-700 dark:text-emerald-400' : 'text-blue-700 dark:text-blue-400'}">
                        {data?.current_status === 'INSIDE' ? 'DENTRO DE LA INSTITUCIÓN' : 'FUERA DE LA INSTITUCIÓN'}
                    </span>
                </div>
            </div>
        </div>
    </div>
{:else if lastResult.is_duplicate}
    <!-- Duplicate Warning Banner -->
    <div class="overflow-hidden rounded-2xl border-2 border-amber-500 bg-amber-500/10 p-5 shadow-lg shadow-amber-500/5">
        <div class="flex items-start gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white shadow-md">
                <AlertTriangle class="h-6 w-6" />
            </div>
            <div class="flex-1">
                <div class="flex items-center gap-2">
                    <span class="rounded-full bg-amber-500 px-2 py-0.5 text-xs font-black uppercase text-white">
                        MOVIMIENTO DUPLICADO
                    </span>
                    <span class="text-xs text-amber-700 dark:text-amber-400">
                        Idempotencia verificada
                    </span>
                </div>
                <h4 class="mt-1 text-base font-bold text-amber-950 dark:text-amber-200">
                    {lastResult.message}
                </h4>
                {#if data?.full_name}
                    <p class="mt-1 text-xs text-amber-800 dark:text-amber-300">
                        Alumno: <strong class="font-bold">{data.full_name}</strong> (Cód: {data.student_code})
                    </p>
                {/if}
            </div>
        </div>
    </div>
{:else}
    <!-- Rejection Error Banner -->
    <div class="overflow-hidden rounded-2xl border-2 border-rose-500 bg-rose-500/10 p-5 shadow-lg shadow-rose-500/5">
        <div class="flex items-start gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-rose-600 text-white shadow-md">
                <AlertCircle class="h-6 w-6" />
            </div>
            <div class="flex-1">
                <div class="flex items-center gap-2">
                    <span class="rounded-full bg-rose-600 px-2.5 py-0.5 text-xs font-black uppercase tracking-wider text-white">
                        MOVIMIENTO RECHAZADO
                    </span>
                    {#if lastResult.reject_reason}
                        <span class="font-mono text-xs font-semibold text-rose-700 dark:text-rose-400">
                            [{lastResult.reject_reason}]
                        </span>
                    {/if}
                </div>

                <h4 class="mt-1.5 text-base sm:text-lg font-bold text-rose-950 dark:text-rose-200">
                    {lastResult.message}
                </h4>

                {#if data?.full_name}
                    <div class="mt-3 flex items-center gap-3 rounded-lg border border-rose-200 bg-white/70 p-2.5 text-xs dark:border-rose-900/50 dark:bg-neutral-900/70">
                        {#if data.photo_url}
                            <img src={data.photo_url} alt="" class="h-9 w-9 rounded-md object-cover" />
                        {/if}
                        <div>
                            <p class="font-bold text-neutral-900 dark:text-white">
                                {data.full_name}
                            </p>
                            <p class="text-neutral-500 dark:text-neutral-400">
                                Cód: {data.student_code} {data.classroom_name ? `• ${data.classroom_name}` : ''}
                            </p>
                        </div>
                    </div>
                {/if}
            </div>
        </div>
    </div>
{/if}
