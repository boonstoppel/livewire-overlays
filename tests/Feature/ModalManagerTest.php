<?php

use Boonstoppel\LivewireOverlays\Livewire\ModalManager;
use Boonstoppel\LivewireOverlays\Tests\Fixtures\DemoModal;
use Boonstoppel\LivewireOverlays\Tests\Fixtures\DemoTab;
use Livewire\Livewire;

beforeEach(fn () => Livewire::component('demo-modal', DemoModal::class));

it('opens a modal and merges attributes and behavior', function () {
    $test = Livewire::test(ModalManager::class)
        ->call('openOverlay', 'demo-modal', ['id' => 1], [], ['close-on-escape' => false]);

    $instance = collect($test->get('instances'))->first();

    expect($instance['attributes']['size'])->toBe('lg')
        ->and($instance['attributes']['sizeClass'])->toBe('lo-size-lg')
        ->and($instance['behavior']['close-on-escape'])->toBeFalse()
        ->and($instance['behavior']['trap-focus'])->toBeTrue()
        ->and($test->get('activeId'))->toBe(array_key_first($test->get('instances')));
});

it('reuses an instance for the same component and arguments', function () {
    Livewire::test(ModalManager::class)
        ->call('openOverlay', 'demo-modal', ['id' => 1])
        ->call('openOverlay', 'demo-modal', ['id' => 1])
        ->assertCount('instances', 1)
        ->call('openOverlay', 'demo-modal', ['id' => 2])
        ->assertCount('instances', 2);
});

it('converts backed enum arguments', function () {
    $test = Livewire::test(ModalManager::class)
        ->call('openOverlay', 'demo-modal', ['id' => 1, 'tab' => 'sharing']);

    expect(collect($test->get('instances'))->first()['arguments']['tab'])->toBe(DemoTab::Sharing);
});

it('rejects components that are not modals', function () {
    Livewire::test(ModalManager::class)->call('openOverlay', 'missing-modal');
})->throws(InvalidArgumentException::class);

it('discards the active instance and clears everything', function () {
    Livewire::test(ModalManager::class)
        ->call('openOverlay', 'demo-modal', ['id' => 1])
        ->call('discardInstance')
        ->assertSet('activeId', null)
        ->assertCount('instances', 0)
        ->call('openOverlay', 'demo-modal', ['id' => 2])
        ->call('clearAll')
        ->assertCount('instances', 0);
});
