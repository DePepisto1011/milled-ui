{{--
    Milled – Chat Loader (Platzhalter für eine ladende Antwort)

    Was: Skelett einer Assistenten-Nachricht: Avatar und einige Textzeilen, solange die Antwort noch nicht begonnen hat.
    Warum: Der Platz bleibt reserviert, die Seite springt nicht. Für Screenreader meldet ein Statustext, dass geladen wird.

    Props:
      lines   Anzahl der Textzeilen (Standard: 3); die letzte ist kürzer
      avatar  false = ohne Avatar-Kreis (Standard: true)
      label   Text für Screenreader (Standard: „Antwort wird geladen“)
--}}
@props(['lines' => 3, 'avatar' => true, 'label' => null])

<div {{ $attributes->class('milled-chat-message milled-chat-message--assistant') }} role="status" aria-live="polite">
    <span class="milled-sr-only">{{ $label ?? __('milled::milled.ai.loading') }}</span>
    @if ($avatar)
        <milled:skeleton :circle="true" width="2rem" height="2rem" class="shrink-0" />
    @endif
    <div class="milled-chat-message__body">
        <milled:skeleton :lines="max(1, (int) $lines)" />
    </div>
</div>
