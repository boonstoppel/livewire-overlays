<?php

namespace Boonstoppel\LivewireOverlays\Livewire;

use BackedEnum;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Mechanisms\ComponentRegistry;
use ReflectionMethod;
use ReflectionNamedType;

abstract class BaseOverlayManager extends Component
{
    #[Locked]
    public ?string $activeId = null;

    /**
     * @var array<string, array{name: string, arguments: array<string, mixed>, behavior: array<string, mixed>, attributes: array<string, mixed>}>
     */
    #[Locked]
    public array $instances = [];

    abstract protected function overlayChannel(): string;

    abstract protected function configSection(): string;

    abstract protected function requiredContract(): string;

    abstract protected function viewName(): string;

    /**
     * @param  string|array<string, mixed>  $component
     * @param  array<string, mixed>  $arguments
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $behavior
     */
    public function openOverlay(
        string|array $component,
        array $arguments = [],
        array $attributes = [],
        array $behavior = [],
    ): void {
        if (is_array($component)) {
            $arguments = is_array($component['arguments'] ?? null) ? $component['arguments'] : $arguments;
            $attributes = is_array($component['attributes'] ?? null) ? $component['attributes'] : $attributes;
            $behavior = is_array($component['behavior'] ?? null) ? $component['behavior'] : $behavior;
            $component = (string) ($component['component'] ?? '');
        }

        $class = $this->resolveOverlayClass($component);

        if ($class === null || ! is_a($class, $this->requiredContract(), true)) {
            throw new InvalidArgumentException("Overlay component [{$component}] must implement [{$this->requiredContract()}].");
        }

        $hydratedArgs = $this->hydrateMountArguments($class, $arguments);
        $instanceId = hash('xxh128', $component.':'.serialize($hydratedArgs));

        $section = $this->configSection();
        $defaultBehavior = (array) config("livewire-overlays.{$section}.default_behavior", []);
        $defaultSize = (string) config("livewire-overlays.{$section}.default_size", '2xl');
        $mergedAttributes = array_merge(['size' => $defaultSize], $class::attributes(), $attributes);
        $sizeMap = (array) config('livewire-overlays.sizes', []);
        $mergedAttributes['sizeClass'] = (string) ($sizeMap[$mergedAttributes['size'] ?? ''] ?? '');

        $this->instances[$instanceId] = [
            'name' => $component,
            'arguments' => $hydratedArgs,
            'behavior' => array_merge($defaultBehavior, $class::behavior(), $behavior),
            'attributes' => $mergedAttributes,
        ];

        $this->activeId = $instanceId;

        $this->dispatch("{$this->overlayChannel()}.activated", id: $instanceId);
    }

    public function discardInstance(?string $instanceId = null): void
    {
        $target = $instanceId ?: $this->activeId;

        if ($target !== null && isset($this->instances[$target])) {
            unset($this->instances[$target]);
        }

        if ($this->activeId === $target) {
            $this->activeId = null;
        }
    }

    public function clearAll(): void
    {
        $this->instances = [];
        $this->activeId = null;
    }

    public function render(): View
    {
        return view($this->viewName());
    }

    private function resolveOverlayClass(string $alias): ?string
    {
        if ($alias === '') {
            return null;
        }

        if (app()->bound('livewire.factory')) {
            return rescue(fn (): string => app('livewire.factory')->resolveComponentClass($alias), report: false);
        }

        if (class_exists(ComponentRegistry::class)) {
            return rescue(fn (): string => app(ComponentRegistry::class)->getClass($alias), report: false);
        }

        return null;
    }

    /**
     * @param  class-string  $class
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function hydrateMountArguments(string $class, array $arguments): array
    {
        if (! method_exists($class, 'mount')) {
            return $arguments;
        }

        $reflection = new ReflectionMethod($class, 'mount');

        foreach ($reflection->getParameters() as $parameter) {
            $name = $parameter->getName();

            if (! array_key_exists($name, $arguments) || is_object($arguments[$name]) || $arguments[$name] === null) {
                continue;
            }

            $type = $parameter->getType();

            if ($type instanceof ReflectionNamedType && ! $type->isBuiltin() && is_subclass_of($type->getName(), BackedEnum::class)) {
                $enumClass = $type->getName();
                $arguments[$name] = $enumClass::from($arguments[$name]);
            }
        }

        return $arguments;
    }
}
