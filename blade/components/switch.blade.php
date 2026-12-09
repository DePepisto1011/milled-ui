{{--
    Milled – Switch (Umschalter)

    Was: Eine Checkbox mit role="switch". Für Ein/Aus-Einstellungen, die sofort wirken.
    Props: label, description.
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
