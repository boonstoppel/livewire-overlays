<?php

namespace Boonstoppel\LivewireOverlays\Livewire;

use Boonstoppel\LivewireOverlays\Contracts\ModalContract;

class ModalManager extends BaseOverlayManager
{
    /**
     * @return array<string, string>
     */
    public function getListeners(): array
    {
        return [
            'modal.open' => 'openOverlay',
        ];
    }

    protected function overlayChannel(): string
    {
        return 'modal';
    }

    protected function configSection(): string
    {
        return 'modal';
    }

    protected function requiredContract(): string
    {
        return ModalContract::class;
    }

    protected function viewName(): string
    {
        return 'overlays::modal-manager';
    }
}
