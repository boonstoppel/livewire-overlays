<?php

namespace Boonstoppel\LivewireOverlays\Contracts;

interface ModalContract
{
    /**
     * @return array<string, mixed>
     */
    public static function behavior(): array;

    /**
     * @return array<string, mixed>
     */
    public static function attributes(): array;
}
