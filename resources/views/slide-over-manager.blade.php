<div
    x-data="createLivewireOverlayController({ channel: 'slide-over' })"
    x-on:keydown.window.escape="closeOn('close-on-escape')"
    x-show="open"
    class="lo-slide-over"
    aria-modal="true"
    x-cloak
>
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="lo-slide-over-backdrop"
        aria-hidden="true"
    ></div>

    <div class="lo-slide-over-viewport">
        <div
            x-show="open && visible"
            x-transition:enter="transform transition ease-in-out duration-300"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transform transition ease-in-out duration-200"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            x-bind:class="sizeClass"
            x-trap.inert.noscroll.noautofocus="Boolean(behavior('trap-focus')) && open"
            x-ref="activePanel"
            tabindex="-1"
            class="lo-slide-over-panel"
        >
            @foreach ($instances as $id => $instance)
                <div
                    x-on:click.outside="closeOn('close-on-backdrop-click')"
                    x-show.immediate="activeId === '{{ $id }}'"
                    x-ref="{{ $id }}"
                    wire:key="{{ $id }}"
                    class="h-full"
                >
                    @livewire($instance['name'], $instance['arguments'], key($id))
                </div>
            @endforeach
        </div>
    </div>
</div>
