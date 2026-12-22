{{--
    Milled – Karte im Kanban-Board

    Ziehbar mit der Maus und per Tastatur verschiebbar (Alt + Pfeiltasten).
    Im Board mit editable erscheinen beim Überfahren und bei Fokus Stift (umbenennen) und Löschen. Zum Umbenennen braucht der Inhalt ein
    Element mit data-milled-card-title; ohne dieses entfällt der Stift.

    Props:
      id   Eindeutige Kennung, wird im Ereignis milled-kanban-move gemeldet
      key  wire:key der Karte (in @foreach z. B. :key="$card->getKey()"); ohne key gilt milled-kanban-card-{id}
      hint  ID des Bedienhinweises (setzt das Board selbst; nur von Hand nötig, wenn die Karte außerhalb von <milled:kanban> entsteht)
    Slots:
      default  Inhalt der Karte

    Livewire: Die Karte bekommt aus id einen festen wire:key (milled-kanban-card-{id}), außer es ist schon ein eigener gesetzt.
    So ordnet Livewire die Karten nach einem Neurendern richtig zu (siehe Hinweis im Board).
--}}
@props(['id', 'key' => null, 'hint' => null])

@php
    // wire:key: eigener wire:key vor Prop key vor dem aus id abgeleiteten (ARCHITECTURE-CONTRACT 6.4)
    if (! $attributes->has('wire:key') && (string) $key !== '') {
        $attributes = $attributes->merge(['wire:key' => (string) $key]);
    } elseif (! $attributes->has('wire:key') && (string) $id !== '') {
        $attributes = $attributes->merge(['wire:key' => 'milled-kanban-card-'.$id]);
    }
@endphp

{{-- aria-describedby zeigt auf den Bedienhinweis des Boards (Alt + Pfeiltasten); das Board setzt seine ID für den Platzhalter ein --}}
<li draggable="true" tabindex="0" data-milled-card data-id="{{ $id }}" aria-roledescription="{{ __('milled::milled.common.draggable_card') }}" aria-describedby="{{ $hint ?? '__milled-kanban-hint__' }}" {{ $attributes->class('milled-card-item') }}>
    <span class="milled-card-item__body">{{ $slot }}</span>
    <span class="milled-card-item__actions">
        <button type="button" class="milled-column__tool" data-action="edit-card" aria-label="{{ __('milled::milled.kanban.rename_card') }}" title="{{ __('milled::milled.kanban.rename') }}">
            <milled:icon name="pencil-square" class="milled-kanban__icon" />
        </button>
        <button type="button" class="milled-column__tool milled-column__tool--danger" data-action="delete-card" aria-label="{{ __('milled::milled.kanban.delete_card') }}" title="{{ __('milled::milled.kanban.delete_card') }}">
            <milled:icon name="trash" class="milled-kanban__icon" />
        </button>
    </span>
</li>
