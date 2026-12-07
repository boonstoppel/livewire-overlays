<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Modal & Slide-over Options
    |--------------------------------------------------------------------------
    */
    'modal' => [
        'default_size' => '2xl',
        'default_behavior' => [
            'close-on-escape' => true,
            'close-on-backdrop-click' => true,
            'trap-focus' => true,
            'remove-state-on-close' => false,
        ],
    ],

    'slide_over' => [
        'default_size' => 'md',
        'default_behavior' => [
            'close-on-escape' => true,
            'close-on-backdrop-click' => true,
            'trap-focus' => true,
            'remove-state-on-close' => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Size Class Mapping
    |--------------------------------------------------------------------------
    */
    'sizes' => [
        'xs' => 'lo-size-xs',
        'sm' => 'lo-size-sm',
        'md' => 'lo-size-md',
        'lg' => 'lo-size-lg',
        'xl' => 'lo-size-xl',
        '2xl' => 'lo-size-2xl',
        '3xl' => 'lo-size-3xl',
        '4xl' => 'lo-size-4xl',
        '5xl' => 'lo-size-5xl',
        '6xl' => 'lo-size-6xl',
        '7xl' => 'lo-size-7xl',
        'fullscreen' => 'lo-size-fullscreen',
    ],

    /*
    |--------------------------------------------------------------------------
    | Instant Tab Skeleton Previews
    |--------------------------------------------------------------------------
    |
    | Map Livewire modal component names to their entity ID argument and tab
    | definitions (`tabName => fluxIconName`) so opening them renders an
    | instant client-side preview while the server mounts the component.
    |
    */
    'previews' => [],

    /*
    |--------------------------------------------------------------------------
    | Per-Tab Modal Size Persistence (Redis / Cache)
    |--------------------------------------------------------------------------
    */
    'size_cache' => [
        'enabled' => true,
        'store' => 'redis',
        'ttl_days' => 30,
        'max_entries' => 200,
        'route' => '/livewire-overlays/sizes',
        'route_name' => 'livewire-overlays.sizes.store',
    ],
];
