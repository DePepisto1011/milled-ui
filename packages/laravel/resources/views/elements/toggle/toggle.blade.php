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
      size      xs | sm | md | lg | xl (Standard: md; base ist veraltet und gilt als md) – Höhe 24/32/40/48/56 px wie Buttons und Eingabefelder
      variant   outline | filled | ghost | subtle (Standard: outline)
      tone      Farbe des aktiven Zustands: neutral | primary | accent | info | success | warning | danger (Standard: primary)
      color     veraltet, alter Name für tone (gilt noch eine Minor-Version); eine freie CSS-Farbe (#hex, rgb(), var(--…)) wirkt weiter
      tooltip   Tooltip-Text; dient bei reinen Icon-Toggles auch als zugänglicher Name
      checked   true = Startzustand an
      disabled  true = nicht bedienbar
    Slots:
      default  Beschriftung statt label
    Attribute: name, value, form, required, wire:model* und x-model* landen an der versteckten Checkbox, wire:key am Rahmen,
    alles andere (class, id, aria-*, data-*, x-on:* …) am sichtbaren Knopf. So zeigt <milled:field for> auf den Knopf.
    Mit on-label/off-label wechselt der Name selbst den Zustand an; aria-pressed entfällt dann (APG: Name bleibt sonst konstant).
--}}
@props(['icon' => null, 'onIcon' => null, 'offIcon' => null, 'label' => null, 'onLabel' => null, 'offLabel' => null, 'size' => 'md', 'variant' => 'outline', 'tone' => null, 'color' => null, 'tooltip' => null, 'checked' => false, 'disabled' => false])

@php
    // base gilt noch als alter Name für md (Vertrag 4.4)
    $size = \Milled\Props::size($size);
    $checked = \Milled\Props::bool($checked);
    $disabled = \Milled\Props::bool($disabled);

    // tone ist die Farbe des aktiven Zustands; color ist der alte Name dafür. Ein Ton in color wird zu tone,
    // eine freie CSS-Farbe wirkt noch als Variable, aber nur, wenn sie keine weiteren Eigenschaften einschleusen kann.
    $toneGiven = filled($tone) ? $tone : null;
    $customColor = null;
    if ($toneGiven === null && filled($color)) {
        $legacyColor = trim((string) $color);
        \Milled\Props::deprecated('color="'.$legacyColor.'"', 'tone');
        if (in_array(strtolower($legacyColor), \Milled\Props::TONES, true)) {
            $toneGiven = strtolower($legacyColor);
        } elseif (preg_match('/^(#[0-9a-f]{3,8}|var\(--[\w-]+\)|(?:rgba?|hsla?|oklch|oklab|lab|lch)\([\d\s.,%\/+-]+\)|[a-z]+)$/i', $legacyColor)) {
            $customColor = $legacyColor;
        }
    }
    $tone = \Milled\Props::tone($toneGiven, 'primary');
    $variant = in_array($variant, ['outline', 'filled', 'ghost', 'subtle'], true) ? $variant : 'outline';
    $offIconName = $offIcon ?? $icon;
    $onIconName = $onIcon ?? $icon;
    $text = $label ?? ($slot->isNotEmpty() ? $slot : null);
    $hasText = $text !== null || $onLabel !== null || $offLabel !== null;
    $switchesLabel = $onLabel !== null || $offLabel !== null;
    $style = $customColor ? '--milled-toggle-color: '.$customColor.';' : null;

    // Feld-Attribute an die Checkbox, wire:key an den Rahmen, der Rest an den Knopf (Audit C2-22)
    $isFieldAttribute = fn (string $key): bool => in_array($key, ['name', 'value', 'form', 'required'], true)
        || (str_starts_with($key, 'wire:') && ! str_starts_with($key, 'wire:key'))
        || str_starts_with($key, 'x-model');
    $fieldAttributes = $attributes->filter(fn ($value, $key) => $isFieldAttribute((string) $key));
    $buttonAttributes = $attributes->filter(fn ($value, $key) => ! $isFieldAttribute((string) $key) && $key !== 'wire:key');
@endphp

<span class="milled-toggle-wrap" x-data="milledToggle({ checked: @js($checked) })" @if ($attributes->has('wire:key')) wire:key="{{ $attributes->get('wire:key') }}" @endif>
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
        {{ $buttonAttributes->class(['milled-toggle', "milled-toggle--{$size}", "milled-toggle--{$variant}", "milled-toggle--tone-{$tone}" => $customColor === null, 'milled-toggle--icon-only' => ! $hasText]) }}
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