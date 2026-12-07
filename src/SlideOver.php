<?php

namespace Boonstoppel\LivewireOverlays;

use Boonstoppel\LivewireOverlays\Contracts\SlideOverContract;
use Livewire\Component;

abstract class SlideOver extends Component implements SlideOverContract
{
    /**
     * @return array<string, mixed>
     */
    public static function behavior(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public static function attributes(): array
    {
        return [];
    }

    public function close(bool $force = false): void
    {
        $this->dispatch('slide-over.close', force: $force);
    }
}
