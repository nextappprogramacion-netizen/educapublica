<script lang="ts">
    import ArrowUpRight from '@lucide/svelte/icons/arrow-up-right';
    import Sparkles from '@lucide/svelte/icons/sparkles';
</script>

<div class="relative mt-auto pt-8 group-data-[collapsible=icon]:hidden">
    <!-- Blue Card Container -->
    <div
        class="relative rounded-3xl bg-blue-600 p-4 text-white shadow-lg shadow-blue-500/20"
    >
        <!-- Background subtle gradient highlight -->
        <div
            class="pointer-events-none absolute -top-8 -right-8 size-32 rounded-full bg-blue-400/25 blur-2xl"
        ></div>

        <!-- Small circular badge top-left -->
        <div
            class="relative z-10 mb-3 flex size-7 items-center justify-center rounded-full bg-white/20 shadow-xs backdrop-blur-md"
        >
            <Sparkles class="size-3.5 text-white" />
        </div>

        <!-- Title and subtitle -->
        <div class="relative z-10 max-w-[56%]">
            <h3 class="text-sm font-bold leading-tight tracking-tight text-white">
                Unlock full version
            </h3>
            <p class="mt-0.5 text-[11px] font-medium text-blue-100">
                20+ métricas
            </p>
        </div>

        <!-- Action button pill -->
        <div class="relative z-10 mt-3">
            <span
                class="inline-flex cursor-pointer items-center gap-1.5 rounded-full bg-neutral-950/90 px-3 py-1.5 text-[10px] font-semibold text-white shadow-sm backdrop-blur-sm transition-all hover:scale-[1.02] hover:bg-neutral-950 active:scale-[0.98]"
            >
                <span>Gestión 2026</span>
                <ArrowUpRight class="size-3" />
            </span>
        </div>

        <!-- Student photo popping out above container (por encima de su contenedor) -->
        <div
            class="pointer-events-none absolute -top-8 -right-0 bottom-0 z-20 flex translate-y-[1px] items-end justify-end"
        >
            <img
                src="/images/promo-student.png"
                alt="Estudiante"
                class="h-45 w-auto max-w-[130px] select-none object-contain object-bottom drop-shadow-xl"
                loading="lazy"
            />
        </div>
    </div>
</div>
