{{-- Milled – Einzelnes Feature im Feature-Grid. Props: icon (Icon-Name), title. Der Text ist der Inhalt. --}}
@props(['icon' => null, 'title'])

<div {{ $attributes->class('milled-feature') }}>
    @if ($icon)<span class="milled-feature__icon"><x-milled::icon :name="$icon" class="size-5" /></span>@endif
    <div>
        <h3 class="milled-feature__title">{{ $title }}</h3>
        <p class="milled-feature__text">{{ $slot }}</p>
    </div>
</div>
