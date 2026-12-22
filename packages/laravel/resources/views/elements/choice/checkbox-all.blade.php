{{--
    Milled – "Alle auswählen"

    Hakt alle Checkboxen der umgebenden <milled:checkbox-group> (oder eines Elements mit data-milled-check-group,
    z. B. einer Tabelle) an oder ab. Sind nur einige angehakt, zeigt sie "teilweise" (Strich).
    Geänderte Einträge lösen input/change aus, wire:model und x-model bekommen den neuen Zustand mit.

    Props:
      label        Beschriftung (Standard: Alle auswählen); ohne sichtbaren Text als aria-label genutzt
      description  Hilfetext unter dem Label
      hide-label   true = Beschriftung nur für Screenreader (z. B. im Tabellenkopf)
--}}
@props(['label' => __('milled::milled.common.select_all'), 'description' => null, 'hideLabel' => false])

{{-- Ohne sichtbaren Text bekommt das Kästchen eine 24 × 24 px große Trefferfläche (milled-check--bare, Audit C2-13) --}}
<label @class(['milled-check', 'milled-check--all', 'milled-check--bare' => $hideLabel]) x-data="milledCheckAll" @if ($hideLabel) title="{{ $label }}" @endif>
    <input type="checkbox" x-ref="box" data-milled-check-all x-on:change="toggleAll()" @if ($hideLabel) aria-label="{{ $label }}" @endif {{ $attributes->class('milled-checkbox') }} />
    @unless ($hideLabel)
        <span class="milled-check__text">
            <span class="milled-check__label">{{ $label }}</span>
            @if ($description)<span class="milled-description">{{ $description }}</span>@endif
        </span>
    @endunless
</label>
