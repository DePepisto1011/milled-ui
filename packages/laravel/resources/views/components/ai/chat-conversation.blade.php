{{--
    Milled – Chat Conversation (Verlauf eines Chats, bleibt unten)

    Was: Ein scrollender Bereich für die Nachrichten. Neue Nachrichten und wachsende Antworten halten ihn unten, solange der Nutzer
         nicht nach oben gescrollt hat. Scrollt er weg, erscheint ein Knopf „Nach unten“; danach steht der Fokus im Verlauf.
    Warum: Der Bereich braucht eine begrenzte Höhe (z. B. class="h-96" oder in einem Flex-Layout mit min-h-0). Für Screenreader ist er ein
           Protokoll (role="log"), das neue Nachrichten höflich ansagt. Solange darin eine Antwort entsteht (<milled:markdown streaming>,
           <milled:reasoning status="running">, ein Werkzeugaufruf mit status pending), ist er von selbst aria-busy, damit die wachsende
           Antwort nicht stückweise angesagt wird; busy setzt das zusätzlich von Hand. Ein <milled:chat-loader> im Verlauf verliert
           seine eigene Statusregion (keine verschachtelte Live-Region, Befund C6-08), der Verlauf sagt ihn an.
           Von außen nach unten holen, z. B. wenn der Nutzer sendet: window.dispatchEvent(new CustomEvent('milled-conversation-scroll')).

    Props:
      label      Zugänglicher Name (Standard: „Unterhaltung“)
      busy       true = eine Antwort entsteht gerade (aria-busy, auch ohne erkennbaren Inhalt)
      threshold  so nah (in Pixeln) am Ende gilt der Verlauf als „unten“ (Standard: 64)
      initial    instant | smooth: Scrollen beim ersten Anzeigen (Standard: instant)
      resize     instant | smooth: Scrollen, wenn unten Inhalt dazukommt, z. B. eine wachsende Antwort (Standard: instant)
    Slots:
      default  die Nachrichten (<milled:chat-message> usw.)
--}}
@props(['label' => null, 'busy' => false, 'threshold' => 64, 'initial' => 'instant', 'resize' => 'instant'])

@php
    $busy = \Milled\Props::bool($busy);
    // Befund C6-08: Ein chat-loader im Verlauf darf keine eigene Statusregion sein (role="status" in role="log" sagt doppelt an).
    // Serverseitig, weil @aware die Standardwerte des Verlaufs nicht sieht, CSS keine Rollen ändert und ARIA nicht per JS
    // nachgesetzt wird (Vertrag 3.3). Der Loader markiert seine Region mit data-milled-loader-live; so trifft das Ersetzen nur
    // ihn. Gilt auch nach einem Livewire-Update, weil der Verlauf dann mitgerendert wird.
    $content = str_replace(' role="status" data-milled-loader-live', '', (string) $slot);
@endphp

<div {{ $attributes->class('milled-conversation') }} x-data="milledConversation(@js(['threshold' => (int) $threshold, 'initial' => $initial === 'smooth' ? 'smooth' : 'instant', 'resize' => $resize === 'smooth' ? 'smooth' : 'instant']))" x-on:milled-conversation-scroll.window="scrollToBottom()">
    <div x-ref="viewport" class="milled-conversation__viewport milled-scrollbar" role="log" aria-live="polite" aria-label="{{ $label ?? __('milled::milled.ai.conversation') }}" data-busy="{{ $busy ? 'true' : 'false' }}" @if ($busy) aria-busy="true" @endif x-bind:aria-busy="busy ? 'true' : null" x-bind:style="fades" tabindex="0" x-on:scroll.passive="onScroll()">
        <div x-ref="content" class="milled-conversation__content">{!! $content !!}</div>
    </div>
    <button type="button" x-ref="scroll" class="milled-btn milled-btn--secondary milled-btn--sm milled-btn--icon milled-conversation__scroll" x-cloak x-show="!atBottom" aria-label="{{ __('milled::milled.ai.conversation_scroll') }}" x-on:click="jumpToBottom()">
        <milled:icon name="arrow-down" />
    </button>
</div>
