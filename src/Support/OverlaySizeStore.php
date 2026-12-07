<?php

namespace Boonstoppel\LivewireOverlays\Support;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

class OverlaySizeStore
{
    private const KEY_PATTERN = '/^[a-z0-9._-]+:[a-z][a-z0-9_-]*$/i';

    /**
     * @return array<string, array{width: int, height: int}>
     */
    public function forUser(int $userId): array
    {
        if (! config('livewire-overlays.size_cache.enabled', true)) {
            return [];
        }

        return rescue(function () use ($userId): array {
            $stored = $this->cache()->get(self::cacheKey($userId));

            if (! is_array($stored)) {
                return [];
            }

            return array_filter(
                $stored,
                fn (mixed $key): bool => is_string($key) && preg_match(self::KEY_PATTERN, $key) === 1,
                ARRAY_FILTER_USE_KEY,
            );
        }, [], report: false);
    }

    /**
     * @param  array<string, array{width: int|numeric-string, height: int|numeric-string}>  $sizes
     */
    public function remember(int $userId, array $sizes): void
    {
        if (! config('livewire-overlays.size_cache.enabled', true)) {
            return;
        }

        $valid = [];

        foreach ($sizes as $key => $size) {
            if (! is_string($key) || strlen($key) > 120 || preg_match(self::KEY_PATTERN, $key) !== 1) {
                continue;
            }

            if (! is_array($size) || ! isset($size['width'], $size['height'])) {
                continue;
            }

            $width = (int) $size['width'];
            $height = (int) $size['height'];

            if ($width < 200 || $width > 4000 || $height < 150 || $height > 4000) {
                continue;
            }

            $valid[$key] = ['width' => $width, 'height' => $height];
        }

        if ($valid === []) {
            return;
        }

        $maxEntries = max(1, (int) config('livewire-overlays.size_cache.max_entries', 200));
        $ttlDays = max(1, (int) config('livewire-overlays.size_cache.ttl_days', 30));

        rescue(function () use ($userId, $valid, $maxEntries, $ttlDays): void {
            $merged = array_merge($this->forUser($userId), $valid);

            if (count($merged) > $maxEntries) {
                $merged = array_slice($merged, -$maxEntries, null, true);
            }

            $this->cache()->put(self::cacheKey($userId), $merged, now()->addDays($ttlDays));
        }, report: false);
    }

    public static function cacheKey(int $userId): string
    {
        return "modal_sizes:user:{$userId}";
    }

    private function cache(): Repository
    {
        $configured = (string) config('livewire-overlays.size_cache.store', 'redis');
        $store = config('cache.default') === 'array' ? 'array' : $configured;

        return Cache::store($store);
    }
}
