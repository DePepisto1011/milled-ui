{{--
    Milled – Prompt Suggestion (Vorschläge für den Start eines Chats)

    Was: Optionaler Titel mit Beschreibung und darunter Vorschläge zum Anklicken, z. B. in einem leeren Chat oder über dem Eingabefeld.
    Warum: Ein Klick auf einen Vorschlag löst das Ereignis milled-prompt mit { text: '…' } aus. Das Eingabefeld (prompt-input) oder
           die eigene Seite hört darauf: x-on:milled-prompt.window="message = $event.detail.text".

    Props:
      title        Überschrift, z. B. „Wobei kann ich helfen?“
      description  Text unter der Überschrift
      variant      pill | card; pill = kompakte Chips, card = Karten mit Titel und Beschreibung (Standard: pill)
    Slots:
      default  die <milled:prompt-suggestion-item>-Vorschläge
--}}
@props(['title' => null, 'description' => null, 'variant' => 'pill'])

@php $variant = $variant === 'card' ? 'card' : 'pill'; @endphp

<section {{ $attributes->class(['milled-prompts', 'milled-prompts--card' => $variant === 'card']) }} aria-label="{{ $title ?? __('milled::milled.ai.suggestions') }}">
    @if ($title || $description)
        <header>
            @if ($title)<h3 class="milled-prompts__title">{{ $title }}</h3>@endif
            @if ($description)<p class="milled-prompts__description">{{ $description }}</p>@endif
        </header>
    @endif
    <div class="milled-prompts__items">{{ $slot }}</div>
</section>
