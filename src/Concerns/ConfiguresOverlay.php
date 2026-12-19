<?php

namespace Boonstoppel\LivewireOverlays\Concerns;

/**
 * Shared defaults for overlay components. Override either method in your
 * own modal or slide-over to change its behavior or attributes.
 */
trait ConfiguresOverlay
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
}
