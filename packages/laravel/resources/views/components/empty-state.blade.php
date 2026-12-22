{{--
    Milled - Empty State (leerer Zustand)

    Props:
      icon  Name eines Icons (Standard: folder)
      title  Überschrift
      description  Erklärung
      level  Überschriften-Ebene 2–6 (Standard: 3, z. B. 2 direkt unter dem Seitentitel); die Größe bleibt gleich
    Slots:
      default  Buttons darunter
--}}
@props(['icon' => 'folder', 'title', 'description' => null, 'level' => 3])

@php
    $level = max(2, min(6, (int) $level ?: 3));
@endphp

<div {{ $attributes->class('milled-empty') }}>
    <span class="milled-empty__icon" aria-hidden="true"><milled:icon :name="$icon" /></span>
    <h{{ $level }} class="milled-empty__title">{{ $title }}</h{{ $level }}>
    @if ($description)<p class="milled-empty__description">{{ $description }}</p>@endif
    @if ($slot->isNotEmpty())<div class="milled-empty__actions">{{ $slot }}</div>@endif
</div>