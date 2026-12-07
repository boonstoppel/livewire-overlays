<?php

namespace Boonstoppel\LivewireOverlays;

use Boonstoppel\LivewireOverlays\Contracts\ModalContract;
use Livewire\Component;

abstract class Modal extends Component implements ModalContract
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
        $this->dispatch('modal.close', force: $force);
    }
}
