{{--
    Milled – Toggle

    Knopfförmiger Schalter für kleine Einstellungen und Modi (z. B. Fett, Raster, Favorit). Anders als der Switch
    sieht er aus wie ein Button und eignet sich gut mit Icons. Technisch ein Button mit aria-pressed;
    der Zustand steht zusätzlich in einer versteckten Checkbox (name, wire:model … gehören dorthin).

    Props:
      icon      Icon-Name; Linien-Icon wenn aus, Icon in der Primärfarbe wenn an
      on-icon    Icon im eingeschalteten Zustand (überschreibt icon)
      off-icon   Icon im ausgeschalteten Zustand (überschreibt icon)
      label     Beschriftung in beiden Zuständen (alternativ der Slot)
      on-label   Beschriftung im eingeschalteten Zustand
      off-label  Beschriftung im ausgeschalteten Zustand
      size      xs | sm | md | lg | xl (Standard: md; base = md) – Höhe 24/32/40/48/56 px wie Buttons und Eingabefelder
      variant   outline | filled | ghost | subtle (Standard: outline)
      color     Farbe des aktiven Zustands als CSS-Farbe oder Token (Standard: Primärfarbe)
      tooltip   Tooltip-Text; dient bei reinen Icon-Toggles auch als zugänglicher Name
      checked   true = Startzustand an
      disabled  true = nicht bedienbar
    Slots:
      default  Beschriftung statt label
    Attribute: name, value, form, required, wire:model* und x-model* landen an der versteckten Checkbox, wire:key am Rahmen,
    alles andere (class, id, aria-*, data-*, x-on:* …) am sichtbaren Knopf. So zeigt <milled:field for> auf den Knopf.
    Mit on-label/off-label wechselt der Name selbst den Zustand an; aria-pressed entfällt dann (APG: Name bleibt sonst konstant).
--}}
@props(['icon' => null, 'onIcon' => null, 'offIcon' => null, 'label' => null, 'onLabel' => null, 'offLabel' => null, 'size' => 'base', 'variant' => 'outline', 'color' => null, 'tooltip' => null, 'checked' => false, 'disabled' => false])

@php
    // md ist der Standard; base bleibt als älterer Name dafür erlaubt
    $size = match ($size) { 'xs', 'sm', 'lg', 'xl' => $size, default => 'base' };
    $variant = in_array($variant, ['outline', 'filled', 'ghost', 'subtle'], true) ? $variant : 'outline';
    $offIconName = $offIcon ?? $icon;
    $onIconName = $onIcon ?? $icon;
    $text = $label ?? ($slot->isNotEmpty() ? $slot : null);
    $hasText = $text !== null || $onLabel !== null || $offLabel !== null;
    $switchesLabel = $onLabel !== null || $offLabel !== null;
    $style = $color ? '--milled-toggle-color: '.$color.';' : null;

    // Feld-Attribute an die Checkbox, wire:key an den Rahmen, der Rest an den Knopf (Audit C2-22)
    $isFieldAttribute = fn (string $key): bool => in_array($key, ['name', 'value', 'form', 'required'], true)
        || (str_starts_with($key, 'wire:') && ! str_starts_with($key, 'wire:key'))
        || str_starts_with($key, 'x-model');
    $fieldAttributes = $attributes->filter(fn ($value, $key) => $isFieldAttribute((string) $key));
    $buttonAttributes = $attributes->filter(fn ($value, $key) => ! $isFieldAttribute((string) $key) && $key !== 'wire:key');
@endphp

<span class="milled-toggle-wrap" x-data="milledToggle({ checked: @js((bool) $checked) })" @if ($attributes->has('wire:key')) wire:key="{{ $attributes->get('wire:key') }}" @endif>
    <button
        type="button"
        @if ($style) style="{{ $style }}" @endif
        @unless ($switchesLabel)
            aria-pressed="{{ $checked ? 'true' : 'false' }}"
            x-bind:aria-pressed="on ? 'true' : 'false'"
        @endunless
        @if ($tooltip) title="{{ $tooltip }}" @if (! $hasText) aria-label="{{ $tooltip }}" @endif @endif
        @disabled($disabled)
        x-on:click="flip()"
        {{ $buttonAttributes->class(['milled-toggle', "milled-toggle--{$size}", "milled-toggle--{$variant}", 'milled-toggle--icon-only' => ! $hasText]) }}
    >
        @if ($offIconName || $onIconName)
            @if ($offIconName)
                <milled:icon :name="$offIconName" class="milled-toggle__icon" x-show="!on" :x-cloak="$checked ? true : null" />
            @endif
            @if ($onIconName)
                <milled:icon :name="$onIconName" class="milled-toggle__icon milled-toggle__icon--on" x-show="on" :x-cloak="$checked ? null : true" />
            @endif
        @endif
        @if ($hasText)
            <span class="milled-toggle__text">
                @if ($onLabel !== null || $offLabel !== null)
                    <span x-show="!on" @if ($checked) x-cloak @endif>{{ $offLabel ?? $text }}</span>
                    <span x-show="on" @unless ($checked) x-cloak @endunless>{{ $onLabel ?? $text }}</span>
                @else
                    {{ $text }}
                @endif
            </span>
        @endif
    </button>
    <input type="checkbox" hidden x-ref="box" @checked($checked) {{ $fieldAttributes }} />
</span>