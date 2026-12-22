{{--
    Milled – Eintrag in der sortierbaren Liste

    Props:
      id  Eindeutige Kennung
    Slots:
      default  Inhalt des Eintrags

    Livewire: Der Eintrag bekommt aus id einen festen wire:key (milled-sortable-item-{id}), außer es ist schon ein eigener gesetzt.
    Wer die neue Reihenfolge auf dem Server speichert, rendert danach in dieser Reihenfolge; rein im Browser sortierte Listen
    bekommen wire:ignore an <milled:sortable>.
--}}
@props(['id'])

@php
    if (! $attributes->has('wire:key') && (string) $id !== '') {
        $attributes = $attributes->merge(['wire:key' => 'milled-sortable-item-'.$id]);
    }
@endphp

<li draggable="true" tabindex="0" data-milled-card data-id="{{ $id }}" aria-roledescription="{{ __('milled::milled.common.draggable_item') }}" {{ $attributes->class('milled-card-item') }}>
    <milled:icon name="bars-3" class="milled-card-item__grip" />
    <span>{{ $slot }}</span>
</li>
