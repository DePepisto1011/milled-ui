{{--
    Milled – Chat List Item (eine Zeile der Chat-Liste)

    Was: Titel, optional Vorschau der letzten Antwort, Zeitangabe und ein Icon. Mit href ein Link, sonst ein Knopf.

    Props:
      title    Titel des Verlaufs (Pflicht)
      preview  Anfang der letzten Antwort
      meta     Zeitangabe rechts, z. B. "2 Std."
      icon     Icon-Name vor dem Titel, z. B. chat-bubble-left-right
      href     Adresse des Verlaufs; macht die Zeile zum Link
      current  true = dieser Verlauf ist gerade geöffnet
--}}
@props(['title', 'preview' => null, 'meta' => null, 'icon' => null, 'href' => null, 'current' => false])

<li>
    <{{ $href ? 'a' : 'button' }} {{ $attributes->class('milled-chat-list__item') }} @if ($href) href="{{ $href }}" @else type="button" @endif @if (\Milled\Props::bool($current)) aria-current="page" @endif>
        @if ($icon)<milled:icon :name="$icon" class="milled-chat-list__icon" />@endif
        <span class="milled-chat-list__text">
            <span class="milled-chat-list__title">{{ $title }}</span>
            @if ($preview)<span class="milled-chat-list__preview">{{ $preview }}</span>@endif
        </span>
        @if ($meta)<span class="milled-chat-list__meta">{{ $meta }}</span>@endif
    </{{ $href ? 'a' : 'button' }}>
</li>
