{{--
    Milled – Spalte im Kanban-Board

    Props:
      id     Eindeutige Kennung der Spalte
      key    wire:key der Spalte (in @foreach z. B. :key="$column->getKey()"); ohne key gilt milled-kanban-column-{id}
      title  Überschrift der Spalte
    Slots:
      default  Karten (kanban-card)
    Im Board mit editable zeigt die Spalte Griff, Stift (umbenennen), Löschen und unten "Karte hinzufügen".
    Livewire: Die Spalte bekommt aus id einen festen wire:key (milled-kanban-column-{id}), außer es ist schon ein eigener gesetzt.
--}}
@props(['id', 'title', 'key' => null])

@php
    // wire:key: eigener wire:key vor Prop key vor dem aus id abgeleiteten (ARCHITECTURE-CONTRACT 6.4)
    if (! $attributes->has('wire:key') && (string) $key !== '') {
        $attributes = $attributes->merge(['wire:key' => (string) $key]);
    } elseif (! $attributes->has('wire:key') && (string) $id !== '') {
        $attributes = $attributes->merge(['wire:key' => 'milled-kanban-column-'.$id]);
    }
    // Anzahl der Karten schon im Server-HTML (nach einem Livewire-Morph sonst leer, Befund C5-25); kanban.js zählt nach Aktionen neu
    $count = substr_count((string) $slot, 'data-milled-card ');
@endphp

<section class="milled-column" data-milled-column data-id="{{ $id }}" aria-label="{{ $title }}" {{ $attributes }}>
    <header class="milled-column__header">
        <button type="button" class="milled-column__grip" draggable="true" data-milled-column-grip aria-label="{{ __('milled::milled.kanban.move_column_hint') }}" title="{{ __('milled::milled.kanban.move_column') }}">
            <milled:icon name="arrows-right-left" class="milled-kanban__icon" />
        </button>
        <span class="milled-column__title" data-milled-column-title>{{ $title }}</span>
        <span class="milled-column__count" data-milled-count>{{ $count }}</span>
        <span class="milled-column__tools">
            <button type="button" class="milled-column__tool" data-action="rename-column" aria-label="{{ __('milled::milled.kanban.rename_column') }}" title="{{ __('milled::milled.kanban.rename') }}">
                <milled:icon name="pencil-square" class="milled-kanban__icon" />
            </button>
            <button type="button" class="milled-column__tool milled-column__tool--danger" data-action="delete-column" aria-label="{{ __('milled::milled.kanban.delete_column') }}" title="{{ __('milled::milled.kanban.delete_column') }}">
                <milled:icon name="trash" class="milled-kanban__icon" />
            </button>
        </span>
    </header>
    <div class="milled-column__confirm" data-milled-confirm hidden role="alertdialog" aria-label="{{ __('milled::milled.kanban.delete_column_confirm') }}">
        <p data-milled-confirm-text></p>
        <div class="milled-column__confirm-actions">
            <milled:button variant="outline-danger" size="sm" data-action="confirm-delete-column">{{ __('milled::milled.kanban.delete') }}</milled:button>
            <milled:button variant="ghost" size="sm" data-action="cancel-delete-column">{{ __('milled::milled.kanban.cancel') }}</milled:button>
        </div>
    </div>
    <ul class="milled-column__list" data-milled-list>{{ $slot }}</ul>
    <footer class="milled-column__footer">
        <button type="button" class="milled-column__add" data-action="open-add-card">
            <milled:icon name="plus" class="milled-kanban__icon" /> {{ __('milled::milled.kanban.add_card') }}
        </button>
        <form class="milled-column__form" data-milled-add-form hidden>
            <milled:input type="text" size="sm" name="titel" placeholder="{{ __('milled::milled.kanban.card_title') }}" aria-label="{{ __('milled::milled.kanban.new_card_title') }}" maxlength="120" autocomplete="off" />
            <div class="milled-column__form-actions">
                <milled:button type="submit" size="sm">{{ __('milled::milled.kanban.add') }}</milled:button>
                <milled:button variant="ghost" size="sm" data-action="cancel-add-card">{{ __('milled::milled.kanban.done') }}</milled:button>
            </div>
        </form>
    </footer>
</section>
