{{--
    Milled - Command-Palette

    Was: Suchfeld mit filterbarer Liste (Strg/Cmd + K). Einträge sind <milled:command-item>.
    Warum: Schneller Zugriff auf Aktionen per Tastatur. Öffnen geht auch mit <milled:command-trigger> um einen Knopf
           oder per Ereignis (milled-open, Name "command"); milled-close mit diesem Namen oder ohne Namen schließt sie.
           Offen bleibt Tab in der Palette und die Seite dahinter scrollt nicht. Pfeile wählen, Pos1/Ende springen an den
           Anfang bzw. das Ende der Liste (solange das Suchfeld leer ist), Enter führt aus, Esc schließt.

    Props:
      teleport     body | #id | .klasse | false: wohin der Overlay im Dokument verschoben wird (Standard: body); dort wirken weder transform, filter, overflow noch z-index der Umgebung auf ihn; false lässt ihn an Ort und Stelle (z. B. in einer Vorschau mit eigenem Preset)
      placeholder  Platzhaltertext im Suchfeld
      shortcut     Taste zusammen mit Strg/Cmd (Standard: k); false = kein Kurzbefehl
      name         Name, falls mehrere Paletten auf einer Seite sind: öffnet dann nur bei <milled:command-trigger name="name"> bzw. dem Ereignis milled-open mit diesem Namen (ohne name heißt sie "command")
      label        Zugänglicher Name des Dialogs und des Suchfelds (Standard: Befehlspalette)
--}}
@props(['placeholder' => __('milled::milled.command.placeholder'), 'shortcut' => 'k', 'name' => null, 'label' => __('milled::milled.command.label'), 'teleport' => 'body'])

@php
    // Wohin der Overlay verschoben wird (Alpine x-teleport): nur body, #id oder .klasse; false = an Ort und Stelle
    $teleportTarget = in_array($teleport, [false, 'false', '0', 0, null, ''], true) ? null : (preg_match('/^(body|[#.][A-Za-z][\w-]*)$/', (string) $teleport) ? (string) $teleport : 'body');
    $teleportOpen = $teleportTarget ? '<template x-teleport="'.e($teleportTarget).'">' : '';
    $teleportClose = $teleportTarget ? '</template>' : '';
    // Stabile ID der Liste (gleich nach einem Livewire-Update); ein id-Attribut gehört dem Wurzelelement, die Liste hängt -list an
    $listId = $attributes->get('id') ? $attributes->get('id').'-list' : \Milled\Milled::id('command-list', $attributes);
    // Kurzbefehl nur als ein Zeichen (sonst ließe sich der Alpine-Ausdruck aufbrechen)
    $shortcut = in_array($shortcut, [false, 'false', '0', 0, null, ''], true) ? null : mb_strtolower(mb_substr((string) $shortcut, 0, 1));
@endphp

<div
    x-data="milledCommand({ name: @js($name ?? 'command') })"
    @if ($shortcut) x-on:keydown.window="($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === @js($shortcut) && ($event.preventDefault(), show())" @endif
    {{-- Mit name öffnet nur das passende Ereignis; ohne name jedes Ereignis ohne Namen --}}
    x-on:milled-command-open.window="(@js($name)) === (typeof $event.detail === 'string' ? $event.detail : null) && show()"
    {{-- milled-open / milled-close: Name (Standard "command") und optional die Art "command"; milled-close ohne Namen schließt alle --}}
    x-on:milled-open.window="onOpen($event)"
    x-on:milled-close.window="onClose($event)"
    {{ $attributes }}
>
    {!! $teleportOpen !!}
    {{-- Esc und Klick auf den Hintergrund schließen über den Overlay-Kern (nur das oberste Overlay) --}}
    <div
        x-ref="backdrop"
        x-show="open"
        x-cloak
        x-transition:enter="milled-overlay--enter"
        x-transition:enter-start="milled-overlay--out"
        x-transition:enter-end="milled-overlay--in"
        x-transition:leave="milled-overlay--leave"
        x-transition:leave-start="milled-overlay--in"
        x-transition:leave-end="milled-overlay--out"
        class="milled-command-backdrop"
        x-on:click.self="outside($event)"
    >
        <div
            x-ref="dialog"
            class="milled-command"
            role="dialog"
            aria-modal="true"
            aria-label="{{ $label }}"
            x-on:keydown.tab="trap($event)"
            x-on:keydown.arrow-down.prevent="move(1)"
            x-on:keydown.arrow-up.prevent="move(-1)"
            x-on:keydown.home="edge($event, false)"
            x-on:keydown.end="edge($event, true)"
            x-on:keydown.enter.prevent="choose()"
        >
            <input
                x-ref="input"
                x-model="query"
                x-on:input="filter()"
                type="text"
                role="combobox"
                aria-label="{{ $label }}"
                aria-expanded="true"
                aria-controls="{{ $listId }}"
                aria-autocomplete="list"
                x-bind:aria-activedescendant="activeId || false"
                autocomplete="off"
                class="milled-command__input"
                placeholder="{{ $placeholder }}"
            />
            <div
                x-ref="list"
                id="{{ $listId }}"
                class="milled-command__list milled-scroll-fade"
                x-data="milledScrollFade"
                role="listbox"
                aria-label="{{ __('milled::milled.command.list') }}"
                x-on:mousemove="hover($event)"
            >{{ $slot }}</div>
            <p x-show="empty" x-cloak class="milled-command__empty" aria-hidden="true">{{ __('milled::milled.common.no_results') }}</p>
            {{-- Ansage für Screenreader, wenn die Filterung nichts ergibt (C3-42); die Region steht immer im DOM --}}
            <p class="milled-sr-only" role="status" aria-live="polite" x-text="empty ? @js(__('milled::milled.common.no_results')) : ''"></p>
        </div>
    </div>
    {!! $teleportClose !!}
</div>
