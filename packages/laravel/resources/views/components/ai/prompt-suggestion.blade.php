{{--
    Milled – Prompt Suggestion (Vorschläge für den Start eines Chats)

    Was: Optionaler Titel mit Beschreibung und darunter Vorschläge zum Anklicken, z. B. in einem leeren Chat oder über dem Eingabefeld.
    Warum: Ein Klick auf einen Vorschlag löst das Ereignis milled-prompt mit { text: '…' } aus. Das Eingabefeld (prompt-input) oder
           die eigene Seite hört darauf: x-on:milled-prompt.window="message = $event.detail.text". Mit for="id" gilt der Vorschlag nur dem
           Eingabefeld mit dieser id (sonst füllt er jedes Eingabefeld der Seite). Der sichtbare Titel benennt den Bereich.

    Props:
      title        Überschrift, z. B. „Wobei kann ich helfen?“
      description  Text unter der Überschrift
      variant      pill | card; pill = kompakte Chips, card = Karten mit Titel und Beschreibung (Standard: pill)
      for          id des Eingabefelds (<milled:prompt-input id="…">), das die Vorschläge füllen sollen (Standard: alle)
      level        Überschriften-Ebene des Titels, 1 bis 6 (Standard: 3)
    Slots:
      default  die <milled:prompt-suggestion-item>-Vorschläge
--}}
@props(['title' => null, 'description' => null, 'variant' => 'pill', 'for' => null, 'level' => 3])

@php
    $variant = $variant === 'card' ? 'card' : 'pill';
    $heading = 'h'.max(1, min(6, (int) $level));
    $titleId = $title ? \Milled\Milled::id('prompts', $attributes).'-title' : null;
@endphp

<section {{ $attributes->class(['milled-prompts', 'milled-prompts--card' => $variant === 'card']) }} @if ($for) data-prompt-target="{{ $for }}" @endif @if ($titleId) aria-labelledby="{{ $titleId }}" @else aria-label="{{ __('milled::milled.ai.suggestions') }}" @endif>
    @if ($title || $description)
        <header>
            @if ($title)<{{ $heading }} class="milled-prompts__title" id="{{ $titleId }}">{{ $title }}</{{ $heading }}>@endif
            @if ($description)<p class="milled-prompts__description">{{ $description }}</p>@endif
        </header>
    @endif
    <div class="milled-prompts__items">{{ $slot }}</div>
</section>
