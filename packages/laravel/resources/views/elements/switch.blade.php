{{--
    Milled – Switch (Umschalter)

    Eine Checkbox mit role="switch" für Ein/Aus-Einstellungen, die sofort wirken. Weitere Attribute landen auf dem input.

    Props:
      label  Beschriftung (alternativ der Slot)
      description  Kleiner Hilfetext unter dem Label
    Slots:
      default  Beschriftung statt label
--}}
@props(['label' => null, 'description' => null])

<label class="milled-check">
    <input type="checkbox" role="switch" {{ $attributes->class('milled-switch') }} />
    @if ($label || $description || $slot->isNotEmpty())
        <span class="milled-check__text">
            <span>{{ $label ?? $slot }}</span>
            @if ($description)<span class="milled-description">{{ $description }}</span>@endif
        </span>
    @endif
</label>
