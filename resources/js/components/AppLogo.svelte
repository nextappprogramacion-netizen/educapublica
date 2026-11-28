<script lang="ts">
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
</script>

<div class="flex items-center gap-2.5">
    <div
        class="flex aspect-square size-8 shrink-0 items-center justify-center border-b-2 border-[#00A09D] bg-[#714B67] text-white"
    >
        <GraduationCap class="size-4.5 stroke-[2] text-white" />
    </div>
    <div class="flex flex-col leading-none group-data-[collapsible=icon]:hidden">
        <span
            class="truncate text-[15px] font-bold tracking-wider text-[#212529] dark:text-white"
        >
            EDUCA
        </span>
        <span
            class="mt-0.5 text-[10px] font-semibold uppercase tracking-widest text-[#00A09D] dark:text-teal-400"
        >
            Gestión Escolar
        </span>
    </div>
</div>
