{{--
    Milled – Chat Tool Group (mehrere Werkzeugaufrufe hintereinander)

    Was: Fasst aufeinanderfolgende <milled:chat-tool>-Aufrufe hinter einer Kopfzeile zusammen („3 Werkzeuge verwendet“), die man aufklappt.
    Warum: Ein Agent ruft oft viele Werkzeuge nacheinander auf; so dominiert die Liste die Antwort nicht.

    Props:
      count  Anzahl der Aufrufe für die Standard-Überschrift „3 Werkzeuge verwendet“ (Einzahl bei 1)
      title  eigene Überschrift statt des Standards
      open   true = aufgeklappt (Standard: zugeklappt)
    Slots:
      default  die <milled:chat-tool>-Karten
--}}
@props(['count' => null, 'title' => null, 'open' => false])

@php
    $open = \Milled\Props::bool($open);
    $id = \Milled\Milled::id('toolgroup', $attributes).'-content';
    $text = $title ?? ($count !== null ? trans_choice('milled::milled.ai.tools_used_count', (int) $count, ['count' => (int) $count]) : __('milled::milled.ai.tools_used_plain'));
@endphp

<div {{ $attributes->class('milled-tool-group') }} x-data="{ open: @js($open) }">
    <button type="button" class="milled-tool-group__trigger" aria-controls="{{ $id }}" aria-expanded="{{ $open ? 'true' : 'false' }}" x-bind:aria-expanded="open ? 'true' : 'false'" x-on:click="open = !open">
        <milled:icon name="wrench-screwdriver" />
        <span>{{ $text }}</span>
        <milled:icon name="chevron-down" class="milled-collapse-chevron" />
    </button>
    <div id="{{ $id }}" class="milled-tool-group__content" x-bind:hidden="!open" @unless ($open) hidden @endunless>
        {{ $slot }}
    </div>
</div>
