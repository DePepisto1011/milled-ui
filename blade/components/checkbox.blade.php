{{--
    Milled – Checkbox

    Props:
      label        Beschriftung (alternativ Slot)
      description  kleiner Hilfetext unter dem Label
    Weitere Attribute (name, value, wire:model, checked …) landen auf dem <input>.
--}}
@props(['label' => null, 'description' => null])

<label class="milled-check">
    <input type="checkbox" {{ $attributes->class('milled-checkbox') }} />
    @if ($label || $description || $slot->isNotEmpty())
        <span class="milled-check__text">
            <span>{{ $label ?? $slot }}</span>
            @if ($description)<span class="milled-description">{{ $description }}</span>@endif
        </span>
    @endif
</label>
