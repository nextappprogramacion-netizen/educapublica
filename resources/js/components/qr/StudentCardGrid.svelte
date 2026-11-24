<script lang="ts">
    import FileDown from '@lucide/svelte/icons/file-down';
    import Printer from '@lucide/svelte/icons/printer';
    import StudentCardPreview from '@/components/qr/StudentCardPreview.svelte';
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
            selectedIds = cards.map(c => c.student.id);
        }
    }

    function toggleSelect(id: number) {
        if (selectedIds.includes(id)) {
            selectedIds = selectedIds.filter(x => x !== id);
        } else {
            selectedIds = [...selectedIds, id];
        }
    }
</script>

<div class="space-y-4">
    <!-- Top toolbar for selection -->
    <div class="flex items-center justify-between rounded-2xl border border-neutral-200/80 bg-white p-4 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex items-center gap-3">
            <input
                type="checkbox"
                checked={selectedIds.length > 0 && selectedIds.length === cards.length}
                onchange={toggleSelectAll}
                class="size-4 rounded-md border-neutral-300 text-blue-600 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-800"
            />
            <span class="text-sm font-medium text-neutral-700 dark:text-neutral-300">
                {selectedIds.length} seleccionados de {cards.length} carnets
            </span>
        </div>

        {#if selectedIds.length > 0}
            <div class="flex items-center gap-2">
                <a
                    href={`${qrRoutes.export.cards()}?student_ids=${selectedIds.join(',')}`}
                    class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-blue-700"
                >
                    <FileDown class="size-4" />
                    Descargar PDF ({selectedIds.length})
                </a>
            </div>
        {/if}
    </div>

    <!-- Cards Grid -->
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
        {#each cards as card (card.student.id)}
            <div class="relative group flex flex-col items-center">
                <!-- Checkbox badge -->
                <div class="absolute top-2 left-2 z-10">
                    <input
                        type="checkbox"
                        checked={selectedIds.includes(card.student.id)}
                        onchange={() => toggleSelect(card.student.id)}
                        class="size-5 rounded-md border-neutral-300 text-blue-600 shadow-sm focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-800"
                    />
                </div>

                <StudentCardPreview {card} scale={0.9} />
            </div>
        {/each}
    </div>
</div>
