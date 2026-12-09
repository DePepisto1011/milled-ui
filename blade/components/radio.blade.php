{{-- Milled – Radio-Button. Props: label, description. Gleicher "name" = eine Gruppe. --}}
@props(['label' => null, 'description' => null])

<label class="milled-check">
    <input type="radio" {{ $attributes->class('milled-radio') }} />
    @if ($label || $description || $slot->isNotEmpty())
        <span class="milled-check__text">
            <span>{{ $label ?? $slot }}</span>
            @if ($description)<span class="milled-description">{{ $description }}</span>@endif
        </span>
    @endif
</label>
