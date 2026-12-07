<div class="flex h-full flex-col bg-white py-6">
    @if ($title ?? false)
        <div class="flex items-start justify-between px-4 sm:px-6">
            <h2 class="text-base font-semibold text-gray-900">{{ $title }}</h2>
            <flux:button icon:variant="outline" wire:click="$dispatch('slide-over.close')" size="sm" icon="x-mark" />
        </div>
    @endif

    <div class="relative mt-4 flex-1 overflow-y-auto">
        {{ $slot }}
    </div>

    @if ($buttons ?? false)
        <div class="flex-none border-t border-gray-200 px-4 pt-3 sm:px-6">
            {{ $buttons }}
        </div>
    @endif
</div>
