<form id="modal" {{ isset($attributes) ? $attributes->only(['x-bind:style', ':style']) : '' }} @class([
    'flex flex-col max-h-[80vh]',
    isset($className) && $className ? $className : '',
]) onsubmit="return false;">
    @if ($title ?? false)
        <div class="flex-none border-b border-gray-200 p-4 sm:px-5 sm:py-4">
            <h3 class="text-lg leading-4 font-medium text-gray-800">{{ $title }}</h3>
        </div>
    @endif

    @if ($header ?? false)
        <div class="flex-none border-b border-gray-200 bg-white px-5 pt-3">
            {{ $header }}
        </div>
    @endif

    @if ($closeButton ?? false)
        <div class="absolute top-2 right-2 opacity-70">
            <flux:button icon:variant="outline" wire:click="$dispatch('modal.close')" size="sm" icon="x-mark" />
        </div>
    @endif

    <div
        x-init="
            $el.addEventListener('wheel', (e) => {
                const target = e.target.closest('textarea, input, select, [contenteditable]');
                if (!target) return;

                const isScrollable = target.scrollHeight > target.clientHeight;
                if (!isScrollable) {
                    e.preventDefault();
                    $el.scrollTop += e.deltaY;
                    return;
                }

                const atTop = target.scrollTop <= 0;
                const atBottom = target.scrollTop + target.clientHeight >= target.scrollHeight - 1;
                if ((e.deltaY < 0 && atTop) || (e.deltaY > 0 && atBottom)) {
                    e.preventDefault();
                    $el.scrollTop += e.deltaY;
                }
            }, { passive: false });
        "
        @class([
            'flex-1 overflow-y-auto bg-white',
            isset($minHeightClass) && $minHeightClass ? $minHeightClass : 'min-h-120',
        ])
    >
        <div class="px-4 pt-2 pb-3">
            {{ $slot }}
        </div>
    </div>

    @if ($buttons ?? false)
        <div class="flex-none border-t border-gray-200 bg-gray-50 px-3 py-2 pb-2.5">
            {{ $buttons }}
        </div>
    @endif
</form>
