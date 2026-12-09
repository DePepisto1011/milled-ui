{{-- Milled – Gruppe in der Sidebar mit kleiner Überschrift. Prop: label. --}}
@props(['label' => null])

<div class="milled-sidebar__group" {{ $attributes }}>
    @if ($label)
        <div class="milled-sidebar__group-label">{{ $label }}</div>
    @endif
    {{ $slot }}
</div>
