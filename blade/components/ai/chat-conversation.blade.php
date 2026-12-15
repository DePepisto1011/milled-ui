{{--
    Milled – Chat Conversation (Verlauf eines Chats, bleibt unten)

    Was: Ein scrollender Bereich für die Nachrichten. Neue Nachrichten und wachsende Antworten halten ihn unten, solange der Nutzer
         nicht nach oben gescrollt hat. Scrollt er weg, erscheint ein Knopf „Nach unten“.
    Warum: Der Bereich braucht eine begrenzte Höhe (z. B. class="h-96" oder in einem Flex-Layout mit min-h-0). Für Screenreader ist er ein
           Protokoll (role="log"), das neue Nachrichten höflich ansagt. Während eine Antwort entsteht, gehört busy dazu.
           Von außen nach unten holen, z. B. wenn der Nutzer sendet: window.dispatchEvent(new CustomEvent('milled-conversation-scroll')).

    Props:
      label      Zugänglicher Name (Standard: „Unterhaltung“)
      busy       true = eine Antwort entsteht gerade (aria-busy)
      threshold  so nah (in Pixeln) am Ende gilt der Verlauf als „unten“ (Standard: 64)
      initial    instant | smooth: Scrollen beim ersten Anzeigen (Standard: instant)
      resize     instant | smooth: Scrollen, wenn unten Inhalt dazukommt, z. B. eine wachsende Antwort (Standard: instant)
    Slots:
      default  die Nachrichten (<milled:chat-message> usw.)
--}}
@props(['label' => null, 'busy' => false, 'threshold' => 64, 'initial' => 'instant', 'resize' => 'instant'])

<div {{ $attributes->class('milled-conversation') }} x-data="milledConversation(@js(['threshold' => (int) $threshold, 'initial' => $initial === 'smooth' ? 'smooth' : 'instant', 'resize' => $resize === 'smooth' ? 'smooth' : 'instant']))" x-on:milled-conversation-scroll.window="scrollToBottom()">
    <div x-ref="viewport" class="milled-conversation__viewport milled-scrollbar" role="log" aria-live="polite" aria-label="{{ $label ?? __('milled::milled.ai.conversation') }}" @if ($busy) aria-busy="true" @endif tabindex="0" x-on:scroll.passive="onScroll()">
        <div x-ref="content" class="milled-conversation__content">{{ $slot }}</div>
    </div>
    <button type="button" class="milled-btn milled-btn--secondary milled-btn--sm milled-btn--icon milled-conversation__scroll" style="display: none" x-show="!atBottom" x-cloak x-transition.opacity.duration.150ms aria-label="{{ __('milled::milled.ai.conversation_scroll') }}" x-on:click="scrollToBottom()">
        <milled:icon name="arrow-down" class="size-4" />
    </button>
</div>
