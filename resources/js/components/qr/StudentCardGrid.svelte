<script lang="ts">
    import FileDown from '@lucide/svelte/icons/file-down';
    import StudentCardPreview from '@/components/qr/StudentCardPreview.svelte';
    import { toUrl } from '@/lib/utils';
    import qrRoutes from '@/routes/qr';
    import type { StudentCardData } from '@/types';

    let {
        cards,
        onExportSelected,
    }: {
        cards: StudentCardData[];
        onExportSelected?: (selectedIds: number[]) => void;
    } = $props();

    let selectedIds = $state<number[]>([]);

    function toggleSelectAll() {
        if (selectedIds.length === cards.length) {
            selectedIds = [];
        } else {
            selectedIds = cards.map((c) => c.student.id);
        }
    }

    function toggleSelect(id: number) {
        if (selectedIds.includes(id)) {
            selectedIds = selectedIds.filter((x) => x !== id);
        } else {
            selectedIds = [...selectedIds, id];
        }
    }
</script>

<div class="space-y-4">
    <!-- Top toolbar for selection -->
    <div class="flex items-center justify-between border border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900">
        <label class="flex cursor-pointer items-center gap-2.5">
            <input
                type="checkbox"
                checked={selectedIds.length > 0 && selectedIds.length === cards.length}
                onchange={toggleSelectAll}
                class="size-4 border-[#ced4da] text-[#00A09D] focus:ring-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800"
            />
            <span class="text-[13px] font-medium text-[#4c4c4c] dark:text-neutral-300">
                {selectedIds.length} seleccionados de {cards.length} carnets
            </span>
        </label>

        {#if selectedIds.length > 0}
            <div class="flex items-center gap-2">
                <a
                    href={`${toUrl(qrRoutes.export.cards())}?student_ids=${selectedIds.join(',')}`}
                    onclick={() => onExportSelected?.(selectedIds)}
                    class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-3 text-[12px] font-semibold uppercase tracking-wide text-white transition-colors hover:bg-[#008784]"
                >
                    <FileDown class="size-3.5" />
                    Descargar PDF ({selectedIds.length})
                </a>
            </div>
        {/if}
    </div>

    <!-- Cards Grid -->
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
        {#each cards as card (card.student.id)}
            <div class="group relative flex flex-col items-center">
                <!-- Checkbox badge -->
                <div class="absolute left-2 top-2 z-10">
                    <input
                        type="checkbox"
                        checked={selectedIds.includes(card.student.id)}
                        onchange={() => toggleSelect(card.student.id)}
                        class="size-4 border-[#ced4da] text-[#00A09D] focus:ring-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800"
                    />
                </div>

                <StudentCardPreview {card} scale={0.9} />
            </div>
        {/each}
    </div>
</div>
