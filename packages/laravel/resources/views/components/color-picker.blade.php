{{--
    Milled - Color Picker

    Farbwahl über Farbfläche (Sättigung/Helligkeit), Farbton-Regler, optional Transparenz-Regler, Farbfelder
    und Eingabe/Einfügen eines Farbwerts. Der Wert steht im gewählten Format in einem versteckten Feld
    (name, wire:model . gehören dorthin). Bedienung auch per Tastatur: Pfeiltasten (Shift oder Bild auf/ab = größere Schritte),
    Pos1/Ende springen an den Rand. Beim Öffnen liegt der Fokus auf der Farbfläche, Esc schließt und gibt ihn zurück.

    Props:
      value        Startfarbe als beliebige CSS-Farbe; wird ins Format umgerechnet
      format       hex | hexa | rgb | rgba | hsl | hsla (Standard: hex); Formate mit a bekommen einen Transparenz-Regler
      type         input | button: Eingabefeld zum Tippen oder Button, der den Wert zeigt (Standard: input)
      placeholder  Platzhalter des Eingabefelds (Standard: passend zum Format)
      size         xs | sm | md | lg | xl (Standard: md; base = md) - Höhe 24/32/40/48/56 px wie Buttons und Eingabefelder
      variant      filled | outline (Standard: filled) - wie beim Input
      swatches     Eigene Farbfelder als Liste ['#ef4444', ['#22c55e', 'Grün']]; false = keine Felder
      dropper      true = Pipette zum Aufnehmen einer Farbe vom Bildschirm (nur wo der Browser es kann)
      clearable    true = Löschen-Knopf, wenn ein Wert gesetzt ist
      copyable     true = Kopieren-Knopf am Eingabefeld (nur mit type input)
      disabled     true = nicht bedienbar
      invalid      true = roter Rahmen und aria-invalid
      id           ID des Eingabefelds bzw. Buttons (damit ein Label per for darauf zeigen kann; dann gilt der Text des Labels als Name)
--}}
@props(['value' => '', 'format' => 'hex', 'type' => 'input', 'placeholder' => null, 'size' => 'md', 'variant' => 'filled', 'swatches' => null, 'dropper' => false, 'clearable' => false, 'copyable' => false, 'disabled' => false, 'invalid' => false, 'id' => null])

@php
    // md ist der Standard; base bleibt als älterer Name dafür erlaubt
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md';
    $variant = $variant === 'outline' ? 'outline' : 'filled';
    $type = $type === 'button' ? 'button' : 'input';
    $format = in_array($format, ['hex', 'hexa', 'rgb', 'rgba', 'hsl', 'hsla'], true) ? $format : 'hex';
    $panelId = \Milled\Milled::id('color', $attributes, $id ? $id.'-panel' : null);

    // Standard-Farbfelder; Einträge sind eine Farbe oder [Farbe, Beschriftung]
    $defaultSwatches = ['#ef4444', '#f97316', '#f59e0b', '#eab308', '#84cc16', '#22c55e', '#14b8a6', '#06b6d4', '#3b82f6', '#6366f1', '#8b5cf6', '#d946ef', '#ec4899', '#f43f5e', '#64748b', '#111827'];
    $swatchList = $swatches === false ? [] : ($swatches ?? $defaultSwatches);
    // Farbwerte landen in einer CSS-Variablen: nur Zeichen einer Farbangabe zulassen (kein ; { } < >)
    $cssColor = fn ($color) => preg_match('/^[#\w\s(),.%\/-]+$/', (string) $color) ? (string) $color : 'transparent';
    $swatchList = collect($swatchList)->map(fn ($s) => is_array($s) ? ['value' => $cssColor($s[0]), 'label' => $s[1] ?? $s[0]] : ['value' => $cssColor($s), 'label' => $s])->values()->all();

    // Ansage der Regler in der Sprache der Seite (Audit C2-49)
    $areaText = __('milled::milled.color.area_text');
    $percentText = __('milled::milled.color.percent');
@endphp

<div
    @class(['milled-color', "milled-color--{$size}" => $size !== 'md', 'milled-color--outline' => $variant === 'outline'])
    @if ($invalid) data-invalid="true" @endif
    x-data="milledColorPicker({ value: @js((string) $value), format: @js($format) })"
    x-milled-dismiss.stop="open"
    x-on:milled-dismiss="open = false; $event.detail.returnFocus && $refs.trigger?.focus()"
>
    <div class="milled-color__field">
        @if ($type === 'input')
            <button type="button" x-ref="trigger" class="milled-color__swatch" aria-haspopup="dialog" aria-controls="{{ $panelId }}" x-bind:aria-expanded="open ? 'true' : 'false'" aria-expanded="false" aria-label="{{ __('milled::milled.color.open') }}" @disabled($disabled) x-on:click="toggle()">
                <span class="milled-color__chip" x-bind:style="has ? '--milled-color-value: ' + css() : ''" x-bind:data-empty="has ? 'false' : 'true'" data-empty="{{ $value === '' ? 'true' : 'false' }}"></span>
            </button>
            {{-- Mit id benennt das sichtbare Label das Feld; das Standard-aria-label würde es überschreiben (Audit C2-48) --}}
            <input type="text" class="milled-color__input" @if ($id) id="{{ $id }}" @else aria-label="{{ __('milled::milled.color.value') }}" @endif x-model="text" x-on:input="fromText()" x-on:blur="normalize()" placeholder="{{ $placeholder ?? '' }}" x-bind:placeholder="@js($placeholder) || placeholder" autocomplete="off" spellcheck="false" @if ($invalid) aria-invalid="true" @endif @disabled($disabled) />
            @if ($copyable)
                <button type="button" class="milled-color__action" aria-label="{{ __('milled::milled.color.copy') }}" x-bind:title="copied ? @js(__('milled::milled.common.copied')) : @js(__('milled::milled.common.copy'))" x-show="has" x-cloak @disabled($disabled) x-on:click="copy()">
                    <milled:icon name="clipboard-document" x-show="!copied" /><milled:icon name="check" x-show="copied" x-cloak />
                </button>
            @endif
        @else
            <button type="button" x-ref="trigger" class="milled-color__button" @if ($id) id="{{ $id }}" @endif aria-haspopup="dialog" aria-controls="{{ $panelId }}" x-bind:aria-expanded="open ? 'true' : 'false'" aria-expanded="false" @if ($invalid) aria-invalid="true" @endif @disabled($disabled) x-on:click="toggle()">
                <span class="milled-color__chip" x-bind:style="has ? '--milled-color-value: ' + css() : ''" x-bind:data-empty="has ? 'false' : 'true'" data-empty="{{ $value === '' ? 'true' : 'false' }}"></span>
                <span class="milled-color__value" x-text="has ? output() : @js($placeholder ?? __('milled::milled.color.choose'))">{{ $placeholder ?? __('milled::milled.color.choose') }}</span>
            </button>
        @endif
        {{-- Löschen ist ein eigener Knopf neben dem Auslöser, nicht in ihm verschachtelt (Audit C2-50) --}}
        @if ($clearable)
            <button type="button" class="milled-color__action" aria-label="{{ __('milled::milled.color.clear') }}" x-show="has" x-cloak @disabled($disabled) x-on:click="clear()"><milled:icon name="x-mark" /></button>
        @endif
    </div>
    <input type="hidden" x-ref="hidden" {{ $attributes }} value="{{ $value }}" />

    <div x-show="open" x-cloak id="{{ $panelId }}" role="dialog" aria-label="{{ __('milled::milled.color.choose') }}" class="milled-panel milled-color__panel">
        <div
            x-ref="area"
            class="milled-color__area"
            role="slider"
            tabindex="0"
            aria-label="{{ __('milled::milled.color.area') }}"
            aria-valuemin="0"
            aria-valuemax="100"
            x-bind:aria-valuenow="Math.round(s * 100)"
            x-bind:aria-valuetext="@js($areaText).replace(':s', Math.round(s * 100)).replace(':v', Math.round(v * 100))"
            x-bind:style="'background-color:' + hueColor()"
            x-on:pointerdown="dragArea($event)"
            x-on:keydown="keyArea($event)"
        >
            <span class="milled-color__thumb" x-bind:style="'left:' + (s * 100) + '%; top:' + ((1 - v) * 100) + '%; background:' + opaque()"></span>
        </div>
        <div class="milled-color__sliders">
            <div class="milled-color__bars">
                <div class="milled-color__bar milled-color__bar--hue" role="slider" tabindex="0" aria-label="{{ __('milled::milled.color.hue') }}" aria-valuemin="0" aria-valuemax="360" x-bind:aria-valuenow="Math.round(h)" x-on:pointerdown="dragSlider($event, 'hue')" x-on:keydown="keySlider($event, 'hue')">
                    <span class="milled-color__thumb" x-bind:style="'left:' + (h / 360 * 100) + '%; background:' + hueColor()"></span>
                </div>
                <template x-if="hasAlpha">
                    <div class="milled-color__bar milled-color__bar--alpha" role="slider" tabindex="0" aria-label="{{ __('milled::milled.color.alpha') }}" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="Math.round(a * 100)" x-bind:aria-valuetext="@js($percentText).replace(':value', Math.round(a * 100))" x-bind:style="'--milled-color-solid:' + opaque()" x-on:pointerdown="dragSlider($event, 'alpha')" x-on:keydown="keySlider($event, 'alpha')">
                        <span class="milled-color__thumb" x-bind:style="'left:' + (a * 100) + '%'"></span>
                    </div>
                </template>
            </div>
            @if ($dropper)
                <button type="button" class="milled-color__action milled-color__dropper" aria-label="{{ __('milled::milled.color.eyedropper') }}" x-bind:disabled="!supportsDropper()" x-on:click="pickFromScreen()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 11.25 1.5 1.5.75-.75V8.758l2.276-.61a3 3 0 1 0-3.675-3.675l-.61 2.277H12l-.75.75 1.5 1.5M15 11.25l-8.47 8.47c-.34.34-.8.53-1.28.53s-.94.19-1.28.53l-.97.97-.75-.75.97-.97c.34-.34.53-.8.53-1.28s.19-.94.53-1.28L12.75 9M15 11.25 12.75 9" /></svg>
                </button>
            @endif
        </div>
        @if (count($swatchList))
            <div class="milled-color__swatches" role="group" aria-label="{{ __('milled::milled.color.swatches') }}">
                @foreach ($swatchList as $swatch)
                    <button type="button" class="milled-color__swatchbtn" style="--milled-swatch: {{ $swatch['value'] }}" title="{{ $swatch['label'] }}" aria-label="{{ $swatch['label'] }}" x-on:click="setSwatch(@js($swatch['value']))"></button>
                @endforeach
            </div>
        @endif
        @if ($type === 'button')
            <input type="text" class="milled-input milled-input--sm" x-model="text" x-on:input="fromText()" x-on:blur="normalize()" aria-label="{{ __('milled::milled.color.value') }}" autocomplete="off" spellcheck="false" x-bind:placeholder="placeholder" />
        @endif
    </div>
</div>
