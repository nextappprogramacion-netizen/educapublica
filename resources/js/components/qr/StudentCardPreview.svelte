<script lang="ts">
    import User from '@lucide/svelte/icons/user';
    import type { StudentCardData } from '@/types';

    let {
        card,
        scale = 1,
        class: className = '',
    }: {
        card: StudentCardData;
        scale?: number;
        class?: string;
    } = $props();
</script>

<!-- CR-80 Card Physical standard: 54mm x 85.6mm (proportion ~ 1 : 1.585) -->
<div
    class="relative flex flex-col justify-between overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-slate-900/10 dark:bg-slate-950 dark:ring-white/10 {className}"
    style="width: {280 * scale}px; height: {444 * scale}px;"
>
    <!-- Card Header -->
    <div class="bg-blue-900 px-4 py-3 text-center text-white border-b-2 border-amber-400">
        <h3 class="text-xs font-black tracking-wide uppercase line-clamp-1">
            {card.institution_name}
        </h3>
        <p class="mt-0.5 text-[9px] font-bold tracking-widest text-amber-300 uppercase">
            IDENTIFICACIÓN ESCOLAR
        </p>
        <span class="inline-block mt-0.5 text-[8px] font-medium text-blue-200">
            AÑO ACADÉMICO {card.school_year}
        </span>
    </div>

    <!-- Card Body -->
    <div class="flex flex-1 flex-col items-center justify-between p-3.5 text-center bg-radial from-slate-50 to-white dark:from-slate-900 dark:to-slate-950">
        <!-- Photo Frame -->
        <div class="relative size-24 shrink-0 overflow-hidden rounded-xl border-2 border-blue-900 bg-slate-100 shadow-xs dark:border-blue-700 dark:bg-slate-800">
            {#if card.photo_base64 || card.student.photo_url}
                <img
                    src={card.photo_base64 || card.student.photo_url || ''}
                    alt={card.student.full_name}
                    class="h-full w-full object-cover"
                />
            {:else}
                <div class="flex h-full w-full flex-col items-center justify-center text-slate-400">
                    <User class="size-10 stroke-[1.5]" />
                    <span class="text-[8px] font-bold text-amber-600 dark:text-amber-400">FOTO PENDIENTE</span>
                </div>
            {/if}
        </div>

        <!-- Student Meta -->
        <div class="w-full mt-2">
            <span class="inline-block rounded-md bg-indigo-50 px-2 py-0.5 text-[10px] font-extrabold tracking-wider text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300">
                {card.student.code}
            </span>
            <h4 class="mt-1 text-xs font-black text-slate-900 uppercase leading-snug line-clamp-2 dark:text-white">
                {card.student.full_name}
            </h4>
            <div class="mt-1 text-[10px] font-semibold text-slate-600 uppercase dark:text-slate-400">
                <span>{card.academic_level}</span>
                <span class="mx-1">•</span>
                <span class="text-blue-700 dark:text-blue-400">{card.classroom_name}</span>
                {#if card.shift_name}
                    <div class="mt-0.5 text-[9px] font-bold text-teal-700 dark:text-teal-400">
                        TURNO {card.shift_name}
                    </div>
                {/if}
            </div>
        </div>

        <!-- High contrast QR Code -->
        <div class="mt-2 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xs dark:border-slate-800">
            {#if card.qr_base64}
                <img
                    src={card.qr_base64}
                    alt="QR"
                    class="size-20 object-contain"
                />
            {:else}
                <div class="flex size-20 items-center justify-center text-[9px] font-bold text-rose-500">
                    QR PENDIENTE
                </div>
            {/if}
        </div>
    </div>

    <!-- Card Footer -->
    <div class="bg-slate-900 px-3 py-1.5 text-center text-[8px] font-bold tracking-wider text-slate-300 uppercase">
        CONTROL DE ASISTENCIA Y ACCESO ESCOLAR
    </div>
</div>
