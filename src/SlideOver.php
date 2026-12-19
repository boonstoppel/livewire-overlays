<?php

namespace Boonstoppel\LivewireOverlays;

use Boonstoppel\LivewireOverlays\Concerns\ConfiguresOverlay;
use Boonstoppel\LivewireOverlays\Contracts\SlideOverContract;
use Livewire\Component;

abstract class SlideOver extends Component implements SlideOverContract
{
    use ConfiguresOverlay;

    public function close(bool $force = false): void
    {
        $this->dispatch('slide-over.close', force: $force);
    }
}
