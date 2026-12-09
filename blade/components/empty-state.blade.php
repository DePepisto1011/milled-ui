{{--
    Milled – Empty State (leerer Zustand)
    Props: icon (Standard: folder), title, description. Slot = Buttons darunter.
--}}
@props(['icon' => 'folder', 'title', 'description' => null])

<div {{ $attributes->class('milled-empty') }}>
    <span class="milled-empty__icon"><x-milled::icon :name="$icon" class="size-6" /></span>
    <h3 class="milled-empty__title">{{ $title }}</h3>
    @if ($description)<p class="milled-empty__description">{{ $description }}</p>@endif
    @if ($slot->isNotEmpty())<div class="milled-empty__actions">{{ $slot }}</div>@endif
</div>
