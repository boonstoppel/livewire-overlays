<?php

namespace Boonstoppel\LivewireOverlays;

use Boonstoppel\LivewireOverlays\Http\Controllers\StoreOverlaySizesController;
use Boonstoppel\LivewireOverlays\Livewire\ModalManager;
use Boonstoppel\LivewireOverlays\Livewire\SlideOverManager;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class LivewireOverlaysServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/livewire-overlays.php', 'livewire-overlays');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'overlays');
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'overlays');

        Livewire::component('overlay-modals', ModalManager::class);
        Livewire::component('overlay-slide-overs', SlideOverManager::class);

        if (config('livewire-overlays.size_cache.enabled', true) && ! $this->app->routesAreCached()) {
            Route::middleware(['web', 'auth'])
                ->post(
                    (string) config('livewire-overlays.size_cache.route', '/livewire-overlays/sizes'),
                    StoreOverlaySizesController::class,
                )
                ->name((string) config('livewire-overlays.size_cache.route_name', 'livewire-overlays.sizes.store'));
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/livewire-overlays.php' => config_path('livewire-overlays.php'),
            ], 'livewire-overlays-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/overlays'),
            ], 'livewire-overlays-views');
        }
    }
}
