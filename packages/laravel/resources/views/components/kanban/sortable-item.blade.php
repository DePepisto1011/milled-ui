{{--
    Milled – Eintrag in der sortierbaren Liste

    Props:
      id   Eindeutige Kennung
      key  wire:key des Eintrags (in @foreach z. B. :key="$item->getKey()"); ohne key gilt milled-sortable-item-{id}
    Slots:
      default  Inhalt des Eintrags

    Livewire: Der Eintrag bekommt aus id einen festen wire:key (milled-sortable-item-{id}), außer es ist schon ein eigener gesetzt.
    Wer die neue Reihenfolge auf dem Server speichert, rendert danach in dieser Reihenfolge; rein im Browser sortierte Listen
    bekommen wire:ignore an <milled:sortable>.
--}}
@props(['id', 'key' => null])

@php
    // wire:key: eigener wire:key vor Prop key vor dem aus id abgeleiteten (ARCHITECTURE-CONTRACT 6.4)
    if (! $attributes->has('wire:key') && (string) $key !== '') {
        $attributes = $attributes->merge(['wire:key' => (string) $key]);
    } elseif (! $attributes->has('wire:key') && (string) $id !== '') {
        $attributes = $attributes->merge(['wire:key' => 'milled-sortable-item-'.$id]);
    }
@endphp

{{-- aria-describedby zeigt auf den Bedienhinweis der Liste; <milled:sortable> setzt seine ID für den Platzhalter ein --}}
<li draggable="true" tabindex="0" data-milled-card data-id="{{ $id }}" aria-roledescription="{{ __('milled::milled.common.draggable_item') }}" aria-describedby="__milled-kanban-hint__" {{ $attributes->class('milled-card-item') }}>
    <milled:icon name="bars-3" class="milled-card-item__grip" />
    <span>{{ $slot }}</span>
</li>
