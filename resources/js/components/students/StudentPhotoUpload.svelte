<script lang="ts">
    import Camera from '@lucide/svelte/icons/camera';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import Upload from '@lucide/svelte/icons/upload';
    import StudentAvatar from './StudentAvatar.svelte';

    let {
        photoUrl = null,
        name = '',
        onPhotoChange,
        onPhotoRemove,
    }: {
        photoUrl?: string | null;
        name?: string;
        onPhotoChange: (file: File | null) => void;
        onPhotoRemove?: () => void;
    } = $props();

    let previewUrl = $state<string | null>(null);
    let errorMessage = $state<string | null>(null);
    let fileInput: HTMLInputElement;

    const displayUrl = $derived(previewUrl || photoUrl);

    function handleFileSelected(event: Event) {
        const input = event.target as HTMLInputElement;
        const file = input.files?.[0];

        errorMessage = null;

        if (!file) {
            return;
        }

        const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!validTypes.includes(file.type)) {
            errorMessage = 'Solo se admiten imágenes en formato JPG, PNG o WEBP.';
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            errorMessage = 'La imagen excede el límite máximo de 2 MB.';
            return;
        }

        previewUrl = URL.createObjectURL(file);
        onPhotoChange(file);
    }

    function removeCurrentPhoto() {
        previewUrl = null;
        errorMessage = null;
        if (fileInput) {
            fileInput.value = '';
        }
        onPhotoChange(null);
        if (onPhotoRemove) {
            onPhotoRemove();
        }
    }
</script>

<div class="flex flex-col gap-3">
    <div class="flex items-center gap-5">
        <div class="relative group">
            <StudentAvatar src={displayUrl} {name} size="xl" class="shadow-sm ring-2 ring-neutral-300 dark:ring-neutral-700" />
            <button
                type="button"
                onclick={() => fileInput?.click()}
                class="absolute inset-0 flex flex-col items-center justify-center rounded-full bg-black/40 text-white opacity-0 transition-opacity group-hover:opacity-100 cursor-pointer"
                aria-label="Cambiar fotografía"
            >
                <Camera class="size-6" />
                <span class="text-[10px] font-medium mt-1">Cambiar</span>
            </button>
        </div>

        <div class="flex flex-col gap-2">
            <div class="flex items-center gap-2">
                <input
                    bind:this={fileInput}
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="hidden"
                    onchange={handleFileSelected}
                />
                <button
                    type="button"
                    onclick={() => fileInput?.click()}
                    class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-3 py-1.5 text-xs font-semibold text-neutral-700 shadow-xs hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800"
                >
                    <Upload class="size-3.5" />
                    Subir foto
                </button>

                {#if displayUrl}
                    <button
                        type="button"
                        onclick={removeCurrentPhoto}
                        class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/40 dark:text-rose-400 dark:hover:bg-rose-900/50"
                        title="Quitar foto"
                    >
                        <Trash2 class="size-3.5" />
                        Quitar
                    </button>
                {/if}
            </div>

            <p class="text-[11px] text-neutral-500 dark:text-neutral-400">
                Formatos permitidos: JPG, PNG o WEBP. Tamaño máx.: 2 MB.
            </p>
        </div>
    </div>

    {#if errorMessage}
        <p class="text-xs font-medium text-rose-600 dark:text-rose-400">
            {errorMessage}
        </p>
    {/if}
</div>
