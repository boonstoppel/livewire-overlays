<?php

namespace Boonstoppel\LivewireOverlays\Tests\Fixtures;

use Boonstoppel\LivewireOverlays\Modal;

class DemoModal extends Modal
{
    public function mount(int $id = 0, ?DemoTab $tab = null): void {}

    public static function attributes(): array
    {
        return ['size' => 'lg'];
    }

    public function render(): string
    {
        return '<div>demo</div>';
    }
}
