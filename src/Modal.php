<?php

namespace Boonstoppel\LivewireOverlays;

use Boonstoppel\LivewireOverlays\Concerns\ConfiguresOverlay;
use Boonstoppel\LivewireOverlays\Contracts\ModalContract;
use Livewire\Component;

abstract class Modal extends Component implements ModalContract
{
    use ConfiguresOverlay;

    public function close(bool $force = false): void
    {
        $this->dispatch('modal.close', force: $force);
    }
}
