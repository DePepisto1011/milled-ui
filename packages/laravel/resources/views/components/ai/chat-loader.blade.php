{{--
    Milled – Chat Loader (Platzhalter für eine ladende Antwort)

    Was: Skelett einer Assistenten-Nachricht: Avatar und einige Textzeilen, solange die Antwort noch nicht begonnen hat.
    Warum: Der Platz bleibt reserviert, die Seite springt nicht. Für Screenreader meldet ein Statustext, dass geladen wird.
           In <milled:chat-conversation> sagt der Verlauf (role="log") neue Inhalte schon selbst an. Dort entfernt der Verlauf die
           eigene Statusregion des Loaders selbst (serverseitig, auch nach einem Livewire-Update), damit "Antwort wird geladen"
           nicht doppelt ankommt (Befund C6-08); live="false" ist dort nicht mehr nötig.

    Props:
      lines   Anzahl der Textzeilen (Standard: 3); die letzte ist kürzer
      avatar  false = ohne Avatar-Kreis (Standard: true)
      label   Text für Screenreader (Standard: „Antwort wird geladen“)
      live    false = keine eigene Statusregion, nur der versteckte Text (Standard: true)
--}}
@props(['lines' => 3, 'avatar' => true, 'label' => null, 'live' => true])

<div {{ $attributes->class('milled-chat-message milled-chat-message--assistant milled-chat-loader') }} @if (\Milled\Props::bool($live)) role="status" data-milled-loader-live @endif>
    <span class="milled-sr-only">{{ $label ?? __('milled::milled.ai.loading') }}</span>
    @if (\Milled\Props::bool($avatar))
        <milled:skeleton :circle="true" width="2rem" height="2rem" class="milled-chat-message__avatar" />
    @endif
    <div class="milled-chat-message__body" aria-hidden="true">
        <milled:skeleton :lines="max(1, (int) $lines)" />
    </div>
</div>
