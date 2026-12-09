{{--
    Milled – Command-Palette

    Was: Suchfeld mit filterbarer Liste (Strg/Cmd + K). Einträge sind <x-milled::command-item>.
    Warum: Schneller Zugriff auf Aktionen per Tastatur. Öffnen geht auch per Ereignis:
           x-on:click="$dispatch('milled-command-open')"

    Props:
      placeholder  Platzhaltertext im Suchfeld
      shortcut     Taste zusammen mit Strg/Cmd (Standard: k)
--}}
@props(['placeholder' => 'Befehl suchen …', 'shortcut' => 'k'])

@php
    $listId = 'milled-command-list-'.substr(md5(uniqid('', true)), 0, 8);
@endphp

<div
    x-data="milledCommand"
    x-on:keydown.window="($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === '{{ $shortcut }}' && ($event.preventDefault(), show())"
    x-on:milled-command-open.window="show()"
    {{ $attributes }}
>
    <div x-show="open" x-cloak x-transition.opacity.duration.100ms class="milled-command-backdrop" x-on:click.self="close()" x-on:keydown.escape.window="open && close()">
        <div
            class="milled-command"
            role="dialog"
            aria-modal="true"
            aria-label="Befehlspalette"
            x-on:keydown.arrow-down.prevent="move(1)"
            x-on:keydown.arrow-up.prevent="move(-1)"
            x-on:keydown.enter.prevent="choose()"
        >
            <input
                x-ref="input"
                x-model="query"
                x-on:input="filter()"
                type="text"
                role="combobox"
                aria-expanded="true"
                aria-controls="{{ $listId }}"
                aria-autocomplete="list"
                autocomplete="off"
                class="milled-command__input"
                placeholder="{{ $placeholder }}"
            />
            <div x-ref="list" id="{{ $listId }}" class="milled-command__list" role="listbox" aria-label="Befehle">{{ $slot }}</div>
            <p x-show="empty" x-cloak class="milled-command__empty">Keine Treffer.</p>
        </div>
    </div>
</div>
