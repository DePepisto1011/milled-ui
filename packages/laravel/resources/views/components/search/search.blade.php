{{--
    Milled – Search (Such-Overlay)

    Was: Ein Overlay am oberen Rand mit Suchfeld, Trefferliste und Tastaturhinweisen. Die Seite dahinter wird abgedunkelt und
         unscharf. Treffer kommen aus einer festen Liste (items) oder von einer Adresse (source), die mit ?q=… JSON liefert.
    Warum: Eine Seitensuche für Shops, Dokumentationen und Verwaltungen. Anders als die Command-Palette (Befehle) geht es hier
           um Inhalte: Enter öffnet den gewählten Treffer, ohne Auswahl schickt es die Eingabe an eine eigene Suchseite (action).
           Öffnen geht mit <milled:search-trigger> um einen Knopf (mit name nur die passende Suche), per Ereignis (milled-open) oder per Kurzbefehl.

    Aufbau:
      <milled:search source="/suche" action="/suche/ergebnisse" shortcut="/" />
      <milled:search-trigger><milled:button>Suchen</milled:button></milled:search-trigger>

    Die Adresse (source) liefert auf ?q=… eine JSON-Liste: [{"label": "Button", "href": "/docs/button", "description": "…", "group": "Aktionen"}].
    Es zählen nur Adressen, die mit /, #, ? oder http(s):// beginnen. Treffer werden nach group gruppiert.

    Props:
      teleport     body | #id | .klasse | false: wohin der Overlay im Dokument verschoben wird (Standard: body); dort wirken weder transform, filter, overflow noch z-index der Umgebung auf ihn; false lässt ihn an Ort und Stelle (z. B. in einer Vorschau mit eigenem Preset)
      items        feste Trefferliste [['label' => …, 'href' => …, 'description' => …, 'group' => …]] (ohne source)
      source       Adresse für Treffer vom Server (JSON, Abfrage ?q=…); hat Vorrang vor items
      action       Ziel des Formulars, wenn Enter ohne gewählten Treffer gedrückt wird, z. B. eine Suchseite (optional)
      method       get | post (Standard: get)
      param        Name des Suchfelds im Formular (Standard: q)
      min          kleinste Länge der Eingabe, ab der gesucht wird (Standard: 1 bei items, 2 bei source)
      limit        höchste Zahl angezeigter Treffer (Standard: 8)
      name         Name, falls mehrere Suchen auf einer Seite sind: öffnet dann nur bei <milled:search-trigger name="name"> bzw. dem Ereignis milled-open mit diesem Namen (ohne name heißt sie "search")
      shortcut     Kurzbefehl: "/" (außerhalb von Eingabefeldern) oder "mod+k" (Strg/Cmd + Taste); mehrere als Liste ['/', 'mod+k'] oder mit
                   Komma ("/,mod+k"); false = keiner (Standard: false)
      placeholder  Platzhalter im Suchfeld
      label        Zugänglicher Name des Dialogs (Standard: Suche)
    Slots:
      default  Inhalt unter dem Suchfeld, solange noch nichts eingegeben ist, z. B. beliebte Links
--}}
@props(['items' => [], 'source' => null, 'action' => null, 'method' => 'get', 'param' => 'q', 'min' => null, 'limit' => 8, 'name' => null, 'shortcut' => false, 'placeholder' => null, 'label' => null, 'teleport' => 'body'])

@php
    // Wohin der Overlay verschoben wird (Alpine x-teleport): nur body, #id oder .klasse; false = an Ort und Stelle
    $teleportTarget = in_array($teleport, [false, 'false', '0', 0, null, ''], true) ? null : (preg_match('/^(body|[#.][A-Za-z][\w-]*)$/', (string) $teleport) ? (string) $teleport : 'body');
    $teleportOpen = $teleportTarget ? '<template x-teleport="'.e($teleportTarget).'">' : '';
    $teleportClose = $teleportTarget ? '</template>' : '';
    // Stabile ID (gleich nach einem Livewire-Update); ein id-Attribut gehört dem Wurzelelement, die Suche hängt -search an
    $uid = $attributes->get('id') ? $attributes->get('id').'-search' : \Milled\Milled::id('search', $attributes);
    $placeholder ??= __('milled::milled.search.placeholder');
    $label ??= __('milled::milled.search.label');
    $min ??= $source ? 2 : 1;
    $method = strtolower((string) $method) === 'post' ? 'post' : 'get';
    $texts = [
        'loading' => __('milled::milled.search.loading'),
        'none' => __('milled::milled.search.none'),
        'error' => __('milled::milled.search.error'),
        'one' => __('milled::milled.search.one'),
        'many' => __('milled::milled.search.many'),
    ];
    $options = [
        'items' => array_values((array) $items),
        'source' => $source,
        'min' => (int) $min,
        'limit' => max(1, (int) $limit),
        'name' => $name,
        'shortcut' => $shortcut ?: false,
        'texts' => $texts,
        'uid' => $uid,
    ];
@endphp

<div
    x-data="milledSearch(@js($options))"
    x-on:keydown.window="onKey($event)"
    x-on:milled-search-open.window="matches($event) && show()"
    {{-- milled-open / milled-close: Name (Standard "search") und optional die Art "search"; milled-close ohne Namen schließt alle --}}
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
        class="milled-search-backdrop"
        x-on:click.self="outside($event)"
    >
        <div x-ref="panel" class="milled-search" role="dialog" aria-modal="true" aria-label="{{ $label }}" x-on:keydown.tab="trap($event)">
            <form role="search" class="milled-search__form" @if ($action) action="{{ $action }}" method="{{ $method }}" @else action="#" @endif x-on:submit="submit($event)">
                <milled:icon name="magnifying-glass" variant="micro" class="milled-search__icon" />
                <input
                    x-ref="input"
                    x-model="query"
                    x-on:input="onInput()"
                    x-on:keydown.arrow-down.prevent="move(1)"
                    x-on:keydown.arrow-up.prevent="move(-1)"
                    x-on:keydown.home="edge($event, false)"
                    x-on:keydown.end="edge($event, true)"
                    type="search"
                    name="{{ $param }}"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-controls="{{ $uid }}-list"
                    x-bind:aria-expanded="results.length > 0 ? 'true' : 'false'"
                    x-bind:aria-activedescendant="active >= 0 ? optionId(active) : null"
                    autocomplete="off"
                    spellcheck="false"
                    class="milled-search__input"
                    placeholder="{{ $placeholder }}"
                    aria-label="{{ $label }}"
                />
                @if ($action)
                    {{-- Absenden und Schließen: gleiche Form (Ghost-Icon-Knopf sm, Radius control), C3-47 --}}
                    <button type="submit" class="milled-btn milled-btn--ghost milled-btn--icon milled-btn--sm milled-search__button" aria-label="{{ __('milled::milled.search.submit') }}" title="{{ __('milled::milled.search.submit') }}">
                        <milled:icon name="arrow-turn-down-left" variant="micro" />
                    </button>
                @endif
                <milled:close-button class="milled-search__close" label="{{ __('milled::milled.search.close') }}" title="{{ __('milled::milled.search.close') }}" x-on:click="close()" />
            </form>

            <div class="milled-search__body milled-scroll-fade" x-data="milledScrollFade">
                <p class="milled-sr-only" role="status" aria-live="polite" x-text="status()"></p>
                <p x-show="loading" x-cloak class="milled-search__message">{{ $texts['loading'] }} …</p>
                <p x-show="done && !loading && results.length === 0" x-cloak class="milled-search__message milled-search__message--empty" x-text="failed ? @js($texts['error']) : @js($texts['none'])"></p>

                <div x-ref="list" id="{{ $uid }}-list" x-show="results.length > 0" x-cloak role="listbox" aria-label="{{ __('milled::milled.search.results') }}" class="milled-search__results milled-scrollbar">
                    <template x-for="group in groups()" x-bind:key="group.name">
                        <div role="group" x-bind:aria-label="group.name || null">
                            <div class="milled-search__group" x-show="group.name" aria-hidden="true" x-text="group.name"></div>
                            <template x-for="item in group.items" x-bind:key="item.index">
                                <a role="option" tabindex="-1" class="milled-row milled-search__item" x-bind:id="optionId(item.index)" x-bind:href="item.href" x-bind:aria-selected="active === item.index ? 'true' : 'false'" x-on:mousemove="active = item.index">
                                    <span class="milled-search__item-label" x-text="item.label"></span>
                                    <span class="milled-search__item-description" x-show="item.description" x-text="item.description"></span>
                                </a>
                            </template>
                        </div>
                    </template>
                </div>

                @if ($slot->isNotEmpty())
                    <div x-show="query.trim() === ''" x-cloak class="milled-search__intro">{{ $slot }}</div>
                @endif
            </div>

            <div class="milled-search__footer" aria-hidden="true">
                <span class="milled-search__hint"><kbd class="milled-kbd milled-kbd--sm"><milled:icon name="arrow-turn-down-left" variant="micro" /></kbd> {{ __('milled::milled.search.hint_select') }}</span>
                <span class="milled-search__hint"><kbd class="milled-kbd milled-kbd--sm">↑</kbd><kbd class="milled-kbd milled-kbd--sm">↓</kbd> {{ __('milled::milled.search.hint_navigate') }}</span>
                <span class="milled-search__hint"><kbd class="milled-kbd milled-kbd--sm">esc</kbd> {{ __('milled::milled.search.hint_close') }}</span>
            </div>
        </div>
    </div>
    {!! $teleportClose !!}
</div>
