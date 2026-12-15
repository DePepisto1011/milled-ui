{{--
    Milled – Prompt Suggestion Item (ein Vorschlag)

    Was: Ein Knopf mit Titel und optional einer Beschreibung. Ein Klick sendet das Ereignis milled-prompt mit dem Text.

    Props:
      title        Text des Vorschlags (Pflicht)
      description  Zweite Zeile; in der Variante card sichtbar
      text         Was als Prompt gesendet wird (Standard: der Titel); so kann der Knopf kurz sein und der Prompt lang
--}}
@props(['title', 'description' => null, 'text' => null])

<button type="button" {{ $attributes->class('milled-prompt') }} x-on:click="$dispatch('milled-prompt', { text: @js($text ?? $title) })">
    <span class="milled-prompt__title">{{ $title }}</span>
    @if ($description)<span class="milled-prompt__description">{{ $description }}</span>@endif
</button>
