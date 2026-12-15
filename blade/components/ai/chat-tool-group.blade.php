{{--
    Milled – Chat Tool Group (mehrere Werkzeugaufrufe hintereinander)

    Was: Fasst aufeinanderfolgende <milled:chat-tool>-Aufrufe hinter einer Kopfzeile zusammen („3 Werkzeuge verwendet“), die man aufklappt.
    Warum: Ein Agent ruft oft viele Werkzeuge nacheinander auf; so dominiert die Liste die Antwort nicht.

    Props:
      count  Anzahl der Aufrufe für die Standard-Überschrift „3 Werkzeuge verwendet“
      title  eigene Überschrift statt des Standards
      open   true = aufgeklappt (Standard: zugeklappt)
    Slots:
      default  die <milled:chat-tool>-Karten
--}}
@props(['count' => null, 'title' => null, 'open' => false])

@php
    $id = 'milled-toolgroup-'.substr(md5(uniqid('', true)), 0, 8);
    $text = $title ?? ($count !== null ? __('milled::milled.ai.tools_used', ['count' => $count]) : __('milled::milled.ai.tools_used', ['count' => '']));
@endphp

<div {{ $attributes->class('milled-tool-group') }} x-data="{ open: @js((bool) $open) }">
    <button type="button" class="milled-reasoning__trigger" aria-controls="{{ $id }}" aria-expanded="{{ $open ? 'true' : 'false' }}" x-bind:aria-expanded="open ? 'true' : 'false'" x-on:click="open = !open">
        <milled:icon name="wrench-screwdriver" class="size-4" />
        <span>{{ trim($text) }}</span>
        <milled:icon name="chevron-down" class="size-4 milled-collapse-chevron" />
    </button>
    <div id="{{ $id }}" class="milled-tool-group__content" x-show="open" @unless ($open) style="display: none" @endunless>
        {{ $slot }}
    </div>
</div>
