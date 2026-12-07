<div class="flex h-full flex-col">
    <div class="absolute top-5 right-5 opacity-70">
        <flux:button icon:variant="outline" wire:click="$dispatch('modal.close')" size="sm" icon="x-mark" />
    </div>

    {{ $slot }}
</div>
