@php
    use Boonstoppel\LivewireOverlays\Support\OverlaySizeStore;
    use Illuminate\Support\Js;
    use Illuminate\Support\Str;

    $sizeClasses = (array) config('livewire-overlays.sizes', []);
    $defaultSizeClass = (string) ($sizeClasses[(string) config('livewire-overlays.modal.default_size', '2xl')] ?? '');

    /** @var array<string, false|array{tabs?: array<string, string>, size?: string, sizeClass?: string}> $previews */
    $previews = collect((array) config('livewire-overlays.previews', []))
        ->map(fn (mixed $preview): array|false => is_array($preview)
            ? $preview + ['sizeClass' => (string) ($sizeClasses[$preview['size'] ?? ''] ?? '')]
            : false)
        ->all();
    $tabbedPreviews = array_filter($previews, fn (array|false $preview): bool => is_array($preview) && ! empty($preview['tabs']));
    $cacheEnabled = (bool) config('livewire-overlays.size_cache.enabled', true);
    $savedSizes = $cacheEnabled && auth()->id() ? app(OverlaySizeStore::class)->forUser((int) auth()->id()) : [];
    $routeName = (string) config('livewire-overlays.size_cache.route_name', 'livewire-overlays.sizes.store');
    $sizeEndpoint = $cacheEnabled && auth()->check() ? route($routeName) : null;
@endphp

<div
    x-data="createLivewireOverlayController({
        channel: 'modal',
        previews: {{ Js::from((object) $previews) }},
        defaultPreview: {{ Js::from((bool) config('livewire-overlays.default_preview', true)) }},
        defaultSizeClass: {{ Js::from($defaultSizeClass) }},
        initialSizes: {{ Js::from((object) $savedSizes) }},
        sizeEndpoint: {{ Js::from($sizeEndpoint) }},
    })"
    x-effect="if (pending && activatedId && activeId === activatedId && visible) swapInActivePanel()"
    x-on:keydown.window.escape="pending ? cancelPending() : closeOn('close-on-escape')"
    x-show="open && ! cancelled"
    class="lo-modal"
    aria-modal="true"
    x-cloak
>
    <div
        x-show="open && ! cancelled"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="lo-modal-backdrop"
        aria-hidden="true"
    ></div>

    <div class="lo-modal-viewport">
        <div class="lo-modal-stage">
            <div
                x-bind:hidden="! (open && visible && ! pending)"
                x-ref="activePanel"
                x-bind:class="sizeClass"
                x-trap.inert.noscroll.noautofocus="Boolean(behavior('trap-focus')) && open"
                tabindex="-1"
                class="lo-modal-panel"
            >
                @foreach ($instances as $id => $instance)
                    <div
                        x-on:click.outside="closeOn('close-on-backdrop-click')"
                        x-bind:hidden="activeId !== '{{ $id }}'"
                        x-ref="{{ $id }}"
                        wire:key="{{ $id }}"
                    >
                        @livewire($instance['name'], $instance['arguments'], key($id))
                    </div>
                @endforeach
            </div>

            <template x-if="pending">
                <div
                    x-ref="pendingPreview"
                    class="lo-modal-panel"
                    x-bind:class="[pending.sizeClass, pending.size ? '[&_.min-h-120]:min-h-0 [&_.min-h-48]:min-h-0' : '']"
                    x-bind:style="pending.size ? { maxWidth: pending.size.width + 'px' } : {}"
                    aria-busy="true"
                >
                    @foreach ($tabbedPreviews as $component => $config)
                        <template x-if="pending.component === '{{ $component }}'">
                            <x-overlays::modal x-bind:style="pending.size ? { height: pending.size.height + 'px' } : {}">
                                <x-slot name="header">
                                    <div class="pointer-events-none">
                                        <flux:tabs>
                                            @foreach ($config['tabs'] as $tab => $icon)
                                                <flux:tab
                                                    :name="$tab"
                                                    :icon="$icon"
                                                    x-bind:data-selected="(pending.tab ?? '{{ array_key_first($config['tabs']) }}') === '{{ $tab }}'"
                                                >
                                                    {{ Str::headline($tab) }}
                                                </flux:tab>
                                            @endforeach
                                        </flux:tabs>
                                    </div>
                                </x-slot>

                                <flux:skeleton.group animate="shimmer" class="grid gap-y-4 px-2">
                                    <div class="grid grid-cols-2 gap-4">
                                        @foreach (range(1, 2) as $field)
                                            <div class="space-y-2">
                                                <flux:skeleton.line class="w-20" />
                                                <flux:skeleton class="h-8 rounded-lg" />
                                            </div>
                                        @endforeach
                                    </div>
                                    @foreach (range(1, 3) as $field)
                                        <div class="space-y-2">
                                            <flux:skeleton.line class="w-28" />
                                            <flux:skeleton class="h-20 rounded-lg" />
                                        </div>
                                    @endforeach
                                </flux:skeleton.group>

                                <x-slot name="buttons">
                                    <div class="flex w-full justify-between">
                                        <flux:skeleton animate="shimmer" class="size-8 rounded-lg" />
                                        <flux:button size="sm" x-on:click="cancelPending()">{{ __('Close') }}</flux:button>
                                    </div>
                                </x-slot>
                            </x-overlays::modal>
                        </template>
                    @endforeach

                    <template x-if="! pending.tabbed">
                        <x-overlays::modal min-height-class="min-h-48" x-bind:style="pending.size ? { height: pending.size.height + 'px' } : {}">
                            <x-slot name="header">
                                <flux:skeleton.group animate="shimmer" class="pb-3">
                                    <flux:skeleton.line class="w-40" />
                                </flux:skeleton.group>
                            </x-slot>

                            <flux:skeleton.group animate="shimmer" class="grid gap-y-4 px-2 pt-2">
                                @foreach (range(1, 2) as $field)
                                    <div class="space-y-2">
                                        <flux:skeleton.line class="w-24" />
                                        <flux:skeleton class="h-8 rounded-lg" />
                                    </div>
                                @endforeach
                            </flux:skeleton.group>

                            <x-slot name="buttons">
                                <div class="flex w-full justify-end">
                                    <flux:button size="sm" x-on:click="cancelPending()">{{ __('Close') }}</flux:button>
                                </div>
                            </x-slot>
                        </x-overlays::modal>
                    </template>
                </div>
            </template>
        </div>
    </div>
</div>
