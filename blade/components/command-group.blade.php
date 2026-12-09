{{-- Milled – Gruppe in der Command-Palette (mit Überschrift) --}}
@props(['label' => null])

<div data-milled-command-group {{ $attributes }}>
    @if ($label)
        <div class="milled-menu-label">{{ $label }}</div>
    @endif
    {{ $slot }}
</div>
