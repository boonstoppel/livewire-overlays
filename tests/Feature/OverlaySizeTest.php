<?php

use Boonstoppel\LivewireOverlays\Support\OverlaySizeStore;
use Illuminate\Foundation\Auth\User;

it('stores and reads valid sizes per user', function () {
    $store = app(OverlaySizeStore::class);

    $store->remember(1, [
        'characters.edit:image' => ['width' => '768', 'height' => 584],
        'bad key' => ['width' => 500, 'height' => 500],
        'a.b:c' => ['width' => 10, 'height' => 500],
    ]);

    expect($store->forUser(1))->toBe(['characters.edit:image' => ['width' => 768, 'height' => 584]])
        ->and($store->forUser(2))->toBe([]);
});

it('keeps only the newest entries', function () {
    config(['livewire-overlays.size_cache.max_entries' => 2]);
    $store = app(OverlaySizeStore::class);

    foreach (['a:one', 'b:two', 'c:three'] as $key) {
        $store->remember(1, [$key => ['width' => 300, 'height' => 300]]);
    }

    expect(array_keys($store->forUser(1)))->toBe(['b:two', 'c:three']);
});

it('requires authentication on the sizes route', function () {
    $this->postJson(route('livewire-overlays.sizes.store'), [])->assertUnauthorized();
});

it('validates and saves sizes for a signed-in user', function () {
    $user = (new User)->forceFill(['id' => 5]);

    $this->actingAs($user)
        ->postJson(route('livewire-overlays.sizes.store'), ['sizes' => ['x.y:default' => ['width' => 5000, 'height' => 300]]])
        ->assertUnprocessable();

    $this->actingAs($user)
        ->postJson(route('livewire-overlays.sizes.store'), ['sizes' => ['x.y:default' => ['width' => 640, 'height' => 300]]])
        ->assertOk()
        ->assertJson(['saved' => true]);

    expect(app(OverlaySizeStore::class)->forUser(5))->toHaveKey('x.y:default');
});
