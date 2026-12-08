# Livewire Overlays

Stackable modals and slide-overs for Livewire 3 and 4. Any Livewire component can become a modal or slide-over, and you open it with an event from anywhere: Blade, Alpine, JavaScript or PHP.

Features:

- **Stacking.** Open a modal from inside another modal. Closing the top one brings back the one below, with its state intact.
- **Instant skeleton previews.** Every modal shows an empty panel as soon as it's clicked (tabbed modals a skeleton with their real tabs), then swaps in the real component when it has loaded.
- **Size memory.** The package remembers each modal's size per entity and tab, per user, in Redis or another cache, so the next opening starts at the right size instead of jumping.
- **Slide-overs** that come in from the right.
- **@mentions:** a small Alpine dropdown for any textarea.
- Escape and backdrop-click closing, a focus trap, and sizes from `xs` to `7xl` plus `fullscreen`.

## Contents

- [Installation](#installation)
- [Modals](#modals)
- [Slide-overs](#slide-overs)
- [Behavior and size](#behavior-and-size)
- [Instant skeleton previews](#instant-skeleton-previews)
- [Size memory](#size-memory)
- [@mentions in a textarea](#mentions-in-a-textarea)
- [Events](#events)
- [Configuration](#configuration)
- [Customizing the views](#customizing-the-views)

## Installation

The repository is private, so add it as a VCS repository first. Composer needs a GitHub token that can read it, either in `auth.json` or `COMPOSER_AUTH`:

```json
"repositories": {
    "livewire-overlays": {
        "type": "vcs",
        "url": "https://github.com/boonstoppel/livewire-overlays"
    }
}
```

```bash
composer require boonstoppel/livewire-overlays
```

Laravel discovers the service provider automatically.

### Assets

Import the CSS and JS into your Vite entry points, and tell Tailwind to scan the package views:

```css
/* resources/css/app.css */
@import 'tailwindcss';
@import '../../vendor/boonstoppel/livewire-overlays/resources/css/livewire-overlays.css';

@source '../../vendor/boonstoppel/livewire-overlays/**/*.blade.php';
```

```js
// resources/js/app.js
import '../../vendor/boonstoppel/livewire-overlays/resources/js/livewire-overlays.js';
```

The JS needs Alpine's [Focus plugin](https://alpinejs.dev/plugins/focus) for `x-trap`. Livewire 3 and 4 already bundle it.

### Layout

Add the managers once, near the end of `<body>` in your layout:

```blade
<body>
    {{ $slot }}

    @livewire('overlay-modals')
    @livewire('overlay-slide-overs')
</body>
```

You only need the managers you use. A layout without slide-overs can leave out `overlay-slide-overs`.

## Modals

### 1. Create a modal component

Create a Livewire component that extends `Boonstoppel\LivewireOverlays\Modal` instead of `Livewire\Component`:

```php
<?php

namespace App\Livewire\Projects;

use App\Models\Project;
use Boonstoppel\LivewireOverlays\Modal;
use Illuminate\Contracts\View\View;

class EditProjectModal extends Modal
{
    public Project $project;

    public string $name = '';

    public function mount(int $projectId): void
    {
        $this->project = Project::findOrFail($projectId);
        $this->authorize('update', $this->project);

        $this->name = $this->project->name;
    }

    public function save(): void
    {
        $this->validate(['name' => ['required', 'string', 'max:255']]);

        $this->project->update(['name' => $this->name]);

        $this->dispatch('project-updated');
        $this->close();
    }

    public function render(): View
    {
        return view('livewire.projects.edit-project-modal');
    }
}
```

### 2. Use the modal layout in its view

`<x-overlays::modal>` gives you a scrolling body with optional title, header and button bars:

```blade
<x-overlays::modal title="Edit project">
    <flux:input wire:model="name" label="Name" />

    <x-slot name="buttons">
        <div class="flex justify-end gap-2">
            <flux:button wire:click="close">Cancel</flux:button>
            <flux:button variant="primary" wire:click="save">Save</flux:button>
        </div>
    </x-slot>
</x-overlays::modal>
```

The component takes these props and slots (write the props in camelCase, as shown):

| Prop / slot | What it does |
|---|---|
| `title` | A title bar at the top. |
| `header` (slot) | A bar under the title, for example tabs. |
| `buttons` (slot) | A footer bar for actions. |
| `closeButton="true"` | Shows an × button in the top-right corner. |
| `minHeightClass` | Replaces the default minimum body height (`min-h-120`). For example, `minHeightClass="min-h-0"` lets a small confirmation modal shrink to fit. |
| `className` | Extra classes on the outer element. |

For a full-bleed image or media modal, use `<x-overlays::modal-image>` instead. It has no padding and puts a close button in the corner:

```blade
<x-overlays::modal-image>
    <img src="{{ $url }}" alt="" class="w-full" />
</x-overlays::modal-image>
```

### 3. Open it

Dispatch `modal.open` with the component's Livewire name and its `mount()` arguments.

From Blade, with Livewire:

```blade
<flux:button wire:click="$dispatch('modal.open', { component: 'projects.edit-project-modal', arguments: { projectId: {{ $project->id }} } })">
    Edit
</flux:button>
```

From Alpine:

```blade
<button x-on:click="$dispatch('modal.open', { component: 'projects.edit-project-modal', arguments: { projectId: 42 } })">
    Edit
</button>
```

From plain JavaScript:

```js
Livewire.dispatch('modal.open', {
    component: 'projects.edit-project-modal',
    arguments: { projectId: 42 },
});
```

From another Livewire component:

```php
$this->dispatch('modal.open', component: 'projects.edit-project-modal', arguments: ['projectId' => 42]);
```

The manager passes `arguments` to `mount()` by name. When a `mount()` parameter is typed as a backed enum, plain values are converted to that enum for you:

```php
public function mount(int $projectId, ProjectTab $tab = ProjectTab::General): void
```

```blade
$dispatch('modal.open', { component: 'projects.edit-project-modal', arguments: { projectId: 42, tab: 'sharing' } })
```

You can also override [behavior and size](#behavior-and-size) when you open a modal:

```js
Livewire.dispatch('modal.open', {
    component: 'projects.edit-project-modal',
    arguments: { projectId: 42 },
    attributes: { size: '5xl' },
    behavior: { 'close-on-backdrop-click': false },
});
```

### 4. Close it

From inside the modal component:

```php
$this->close();          // Close this modal; a modal below it in the stack comes back.
$this->close(force: true); // Close every open modal.
```

From a view or from JavaScript:

```blade
<flux:button wire:click="$dispatch('modal.close')">Close</flux:button>
```

```js
Livewire.dispatch('modal.close');
Livewire.dispatch('modal.close', { force: true });
```

Escape and clicking the backdrop also close the top modal, unless its behavior turns that off.

### Stacking

Opening a modal while another is open puts the new one on top:

```blade
{{-- Inside a scene modal --}}
<flux:badge wire:click="$dispatch('modal.open', { component: 'characters.character-modal', arguments: { characterId: {{ $character->id }} } })">
    {{ $character->name }}
</flux:badge>
```

Closing the character modal brings the scene modal back exactly as it was. Opening a modal with the same component and arguments as one already in the stack reuses that instance.

## Slide-overs

Slide-overs work the same way, with their own base class, events and layout component.

```php
<?php

namespace App\Livewire\Scenes;

use Boonstoppel\LivewireOverlays\SlideOver;
use Illuminate\Contracts\View\View;

class SceneHistory extends SlideOver
{
    public int $sceneId;

    public function mount(int $sceneId): void
    {
        $this->sceneId = $sceneId;
    }

    public static function attributes(): array
    {
        return ['size' => 'lg'];
    }

    public function render(): View
    {
        return view('livewire.scenes.scene-history');
    }
}
```

```blade
{{-- resources/views/livewire/scenes/scene-history.blade.php --}}
<x-overlays::slide-over title="History">
    <ul class="divide-y">
        {{-- ... --}}
    </ul>

    <x-slot name="buttons">
        <flux:button wire:click="close">Done</flux:button>
    </x-slot>
</x-overlays::slide-over>
```

```blade
<flux:button wire:click="$dispatch('slide-over.open', { component: 'scenes.scene-history', arguments: { sceneId: {{ $scene->id }} } })">
    History
</flux:button>
```

To close one, call `$this->close()`, or dispatch `slide-over.close`.

## Behavior and size

Override the static `behavior()` and `attributes()` methods on a modal or slide-over:

```php
public static function behavior(): array
{
    return [
        'close-on-escape' => true,
        'close-on-backdrop-click' => false,
        'trap-focus' => true,
        'remove-state-on-close' => false,
    ];
}

public static function attributes(): array
{
    return [
        'size' => '4xl',
    ];
}
```

| Behavior | Default | What it does |
|---|---|---|
| `close-on-escape` | `true` | Escape closes the top overlay. |
| `close-on-backdrop-click` | `true` | A click outside the panel closes it. |
| `trap-focus` | `true` | Keeps Tab inside the overlay and makes the page behind it inert. On open, the panel itself takes focus, so no control shows a focus ring. |
| `remove-state-on-close` | `false` | Discards a stacked modal's component when it closes, instead of keeping it for when it's reopened. |

The available sizes are `xs`, `sm`, `md`, `lg`, `xl`, `2xl`, `3xl`, `4xl`, `5xl`, `6xl`, `7xl` and `fullscreen`. Modals default to `2xl` and slide-overs to `md`; you can change both defaults in the config.

The defaults come from `config/livewire-overlays.php`. A component's own `behavior()` and `attributes()` override them, and values passed when opening override those.

## Instant skeleton previews

A modal takes a server round trip before it appears. So every modal shows an empty panel straight away, at the modal's remembered size, or else the default modal width. Escape or a click outside it cancels the opening. The real component then swaps in, without a jump if its size has been remembered.

For modals with tabs, register the tabs in `config/livewire-overlays.php` under `previews`, and the skeleton shows the real tab bar with the tab that is about to open highlighted. Any entry can also give a `size` (`'4xl'`) for the skeleton's width before one has been remembered, and `false` opens that modal without a preview, for example one that shows its own:

```php
'previews' => [
    'characters.character-edit-modal' => [
        // Tabs in display order: tab name => Flux icon name.
        // The first tab is the default when no `tab` argument is passed.
        'tabs' => [
            'character' => 'cog-6-tooth',
            'image' => 'photo',
            'notes' => 'paper-clip',
        ],
    ],
    'images.lightbox-modal' => false,
],
```

Set `'default_preview' => false` to preview only the modals listed here.

Open it as usual, optionally with a starting tab:

```blade
$dispatch('modal.open', { component: 'characters.character-edit-modal', arguments: { characterId: 7, tab: 'image' } })
```

For the preview and the size memory to follow tab changes, give the modal a public `$tab` property and dispatch `modal-tab-changed` when it changes:

```php
public string $tab = 'character';

public function updatedTab(string $tab): void
{
    $this->dispatch('modal-tab-changed', tab: $tab);
}
```

```blade
<x-overlays::modal>
    <x-slot name="header">
        <flux:tabs wire:model.live="tab">
            <flux:tab name="character" icon="cog-6-tooth">Character</flux:tab>
            <flux:tab name="image" icon="photo">Image</flux:tab>
            <flux:tab name="notes" icon="paper-clip">Notes</flux:tab>
        </flux:tabs>
    </x-slot>

    <div x-show="$wire.tab === 'character'">...</div>
    <div x-show="$wire.tab === 'image'" x-cloak>...</div>
    <div x-show="$wire.tab === 'notes'" x-cloak>...</div>
</x-overlays::modal>
```

Pressing Escape or Close while the skeleton is showing cancels the opening.

## Size memory

The package measures every previewed modal while it's open. It stores the size per user under the key `component:tab` (`component:default` for modals without tabs), so every record of that modal shares one size per tab. Sizes stored under older keys are ignored. On close it posts the new sizes to `POST /livewire-overlays/sizes`, a route the package registers with `web` and `auth` middleware. The next time that modal opens on that tab, the skeleton and the real modal start at the remembered size.

```php
'size_cache' => [
    'enabled' => true,
    'store' => 'redis',   // any cache store; the `array` store is used when cache.default is `array` (tests)
    'ttl_days' => 30,
    'max_entries' => 200, // per user; the oldest entries are dropped first
    'route' => '/livewire-overlays/sizes',
    'route_name' => 'livewire-overlays.sizes.store',
],
```

Set `enabled` to `false` to turn it off and remove the route. Sizes are only saved for signed-in users.

Your layout needs a CSRF meta tag for the request:

```blade
<meta name="csrf-token" content="{{ csrf_token() }}">
```

To read the stored sizes yourself, for example in a test:

```php
use Boonstoppel\LivewireOverlays\Support\OverlaySizeStore;

app(OverlaySizeStore::class)->forUser($user->id);
// ['characters.character-edit-modal:7:image' => ['width' => 768, 'height' => 584], ...]
```

## @mentions in a textarea

`overlayMention` is an Alpine component that shows a dropdown under the caret when someone types `@` and inserts the chosen name. It works with any textarea, including `flux:textarea`. Each item needs an `id` and a `name`; `firstName` and `photo` are optional.

Provide the items from your component:

```php
use Livewire\Attributes\Computed;

/**
 * @return list<array{id: int, name: string, firstName: string, photo: ?string}>
 */
#[Computed]
public function mentionableCharacters(): array
{
    return Character::query()
        ->whereBelongsTo($this->space)
        ->orderBy('name')
        ->get()
        ->map(fn (Character $character): array => [
            'id' => $character->id,
            'name' => $character->name,
            'firstName' => (string) $character->first_name,
            'photo' => $character->image_path ? asset($character->image_path) : null,
        ])
        ->all();
}
```

Then wrap the textarea and render the menu:

```blade
<div class="relative" x-data="overlayMention({ items: @js($this->mentionableCharacters) })" x-on:click.outside="closeMenu()">
    <flux:textarea x-bind="mentionInput" wire:model.live.debounce.500ms="description" rows="6" />

    <div
        x-show="open"
        x-cloak
        x-bind:style="{ top: menuTop + 'px', left: menuLeft + 'px' }"
        class="absolute z-50 w-56 rounded-lg border bg-white py-1 shadow-lg"
        role="listbox"
    >
        <template x-for="(item, index) in matches" :key="item.id">
            <button
                type="button"
                x-on:mousedown.prevent="choose(item)"
                x-on:mouseenter="selectedIndex = index"
                x-bind:class="selectedIndex === index && 'bg-zinc-100'"
                class="flex w-full items-center gap-2 px-2.5 py-1.5 text-left text-sm"
                role="option"
            >
                <img x-show="item.photo" x-bind:src="item.photo" alt="" class="size-6 rounded-full object-cover" />
                <span x-text="item.name"></span>
            </button>
        </template>
    </div>
</div>
```

The component handles:

- Matching what follows `@` against `name` and `firstName`, anywhere in the name and ignoring case. It shows at most 8 results.
- ↑ and ↓ to move through the list, Enter to pick, and Escape to close the menu without closing the modal.
- Replacing `@query` with the full name and a trailing space, then firing an `input` event, so `wire:model` picks up the change.

Its state for your template is `open`, `matches`, `selectedIndex`, `menuTop` and `menuLeft`. Its methods are `choose(item)` and `closeMenu()`.

## Events

| Event | Direction | Payload |
|---|---|---|
| `modal.open` / `slide-over.open` | you → manager | `component`, `arguments`, `attributes`, `behavior` |
| `modal.close` / `slide-over.close` | you → manager | `force` (optional) |
| `modal.activated` / `slide-over.activated` | manager → page | `id` of the instance shown |
| `modal.closed` / `slide-over.closed` | manager → page | none; sent when the last overlay in the stack closes |
| `modal-tab-changed` | your modal → manager | `tab` |

For example, to clear something on the page once every modal has closed:

```js
Livewire.on('modal.closed', () => {
    history.replaceState(null, '', location.pathname);
});
```

## Configuration

Publish the config file to change the defaults, sizes, previews or size memory:

```bash
php artisan vendor:publish --tag=livewire-overlays-config
```

Each size name maps to a CSS class in `livewire-overlays.css`. To change a width, override that class in your own CSS:

```css
.lo-size-3xl { max-width: 52rem; }
```

## Customizing the views

```bash
php artisan vendor:publish --tag=livewire-overlays-views
```

This copies the managers and the `modal`, `modal-image` and `slide-over` components to `resources/views/vendor/overlays`, where they override the package's own views.

Every element has a stable class you can style: `lo-modal`, `lo-modal-backdrop`, `lo-modal-viewport`, `lo-modal-stage`, `lo-modal-panel`, `lo-slide-over`, `lo-slide-over-backdrop`, `lo-slide-over-viewport` and `lo-slide-over-panel`.

## License

MIT
