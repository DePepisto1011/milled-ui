{{--
    Milled – Toc (Sprungnavigation "Auf dieser Seite")

    Was: Liste aller Überschriften eines Bereichs mit Sprungmarken. Beim Scrollen wird der Abschnitt markiert, in dem man
         gerade liest. Überschriften ohne id bekommen eine aus ihrem Text. Mit weniger als zwei Überschriften bleibt die
         Liste unsichtbar; ohne JavaScript bleibt sie leer.

    Aufbau:
      <milled:toc target="#artikel" selector="h2, h3" class="sticky top-20" />
      <article id="artikel"> <h2>Einleitung</h2> … <h3>Details</h3> … </article>

    Props:
      target    CSS-Selektor des Bereichs, in dem die Überschriften stehen (Standard: main)
      selector  CSS-Selektor der Überschriften im Bereich (Standard: h2[id], h3[id]); h3 werden eingerückt, mit
                data-toc-level="2" lässt sich die Ebene einer Überschrift setzen, mit data-toc-label ein kürzerer Text
      label     Titel und zugänglicher Name der Navigation (Standard: Auf dieser Seite)
      offset    Abstand vom oberen Rand in Pixeln, ab dem ein Abschnitt als erreicht gilt und bis zu dem ein Sprung
                die Überschrift stehen lässt, z. B. für eine feste Kopfzeile (Standard: 96)
      scroller  CSS-Selektor des scrollenden Elements (Standard: die Scroll-Area um den Bereich, z. B. in
                <milled:layout inset>, sonst das Fenster)
    Die Liste baut sich neu auf, wenn sich die Überschriften ändern (Livewire-Update, wire:navigate). ids am besten
    serverseitig setzen, dann bleiben Anker auch nach einem Update gleich.
--}}
@props(['target' => 'main', 'selector' => 'h2[id], h3[id]', 'label' => null, 'offset' => 96, 'scroller' => null])

@php
    $label = $label ?? __('milled::milled.common.on_this_page');
@endphp

<nav x-data="milledToc({ target: @js($target), selector: @js($selector), offset: @js((int) $offset), scroller: @js($scroller) })" hidden x-bind:hidden="items.length < 2" aria-label="{{ $label }}" {{ $attributes->class('milled-toc') }}>
    <p class="milled-toc__title" aria-hidden="true">{{ $label }}</p>
    <ol class="milled-toc__list">
        <template x-for="item in items" :key="item.id">
            <li>
                <a :href="'#' + item.id" class="milled-toc__link" x-bind:class="{ 'milled-toc__link--sub': item.level > 2, 'milled-toc__link--active': item.id === active }" x-bind:aria-current="item.id === active ? 'location' : null" x-text="item.text"></a>
            </li>
        </template>
    </ol>
</nav>
