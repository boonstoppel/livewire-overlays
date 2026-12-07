<?php

namespace Boonstoppel\LivewireOverlays\Livewire;

use Boonstoppel\LivewireOverlays\Contracts\SlideOverContract;

class SlideOverManager extends BaseOverlayManager
{
    /**
     * @return array<string, string>
     */
    public function getListeners(): array
    {
        return [
            'slide-over.open' => 'openOverlay',
        ];
    }

    protected function overlayChannel(): string
    {
        return 'slide-over';
    }

    protected function configSection(): string
    {
        return 'slide_over';
    }

    protected function requiredContract(): string
    {
        return SlideOverContract::class;
    }

    protected function viewName(): string
    {
        return 'overlays::slide-over-manager';
    }
}
