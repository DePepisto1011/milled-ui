{{--
    Milled – Code-Block mit Kopieren-Button

    Was: Zeigt Code hell und gut lesbar an (Vorlage: doc/entwuerfe/Codepreview.png) und kopiert ihn per Klick.
    Warum: Beispiele sollen sich mit einem Klick übernehmen lassen. Die Farben werden serverseitig vergeben,
           es wird also kein zusätzliches JavaScript zum Einfärben geladen.

    Props:
      code      Der Code als Text (alternativ als Slot, dann am besten in @verbatim … @endverbatim)
      copyable  true = Kopieren-Knopf oben rechts (Standard), false = nur Anzeige ohne Knopf
      language  Hinweis für Screenreader/Styling, z. B. css, html, js (die Einfärbung ist sprachübergreifend)

    Einfärbung: Kommentare grau, Strings und @-Regeln türkis, alles andere blau.
--}}
@props(['code' => null, 'language' => 'text', 'copyable' => true])

@php
    $source = rtrim((string) ($code ?? html_entity_decode((string) $slot)), "\r\n");

    // Ein Durchlauf mit mehreren Mustern. Die Reihenfolge ist wichtig: Kommentare und Strings zuerst,
    // damit darin enthaltener Text nicht noch einmal eingefärbt wird.
    $pattern = '~(?<comment>/\*.*?\*/|<!--.*?-->|\{\{--.*?--\}\}|(?<![:\w])//[^\n]*)'
        .'|(?<string>"(?:\\\\.|[^"\\\\\n])*"|\'(?:\\\\.|[^\'\\\\\n])*\')'
        .'|(?<rule>@[a-zA-Z][\w-]*)~su';

    $html = '';
    $offset = 0;
    preg_match_all($pattern, $source, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    foreach ($matches as $match) {
        [$text, $position] = $match[0];
        $html .= e(substr($source, $offset, $position - $offset));
        $type = ! empty($match['comment'][0]) ? 'comment' : (! empty($match['string'][0]) ? 'string' : 'rule');
        $html .= '<span class="milled-code__'.$type.'">'.e($text).'</span>';
        $offset = $position + strlen($text);
    }
    $html .= e(substr($source, $offset));
@endphp

<div x-data="milledCopy" {{ $attributes->class('milled-code') }}>
    @if ($copyable)
    <button
        type="button"
        class="milled-code__copy"
        x-on:click="copy()"
        aria-label="Code kopieren"
        x-bind:aria-label="copied ? 'Kopiert' : 'Code kopieren'"
        x-bind:title="copied ? 'Kopiert' : 'Code kopieren'"
    >
        <svg x-show="!copied" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9 3h6.5L20 7.5V17a2 2 0 01-2 2h-1V8.5L13.5 5H9a2 2 0 012-2z" opacity=".55" /><path d="M5 6a2 2 0 012-2h5l4 4v9a2 2 0 01-2 2H7a2 2 0 01-2-2V6z" /></svg>
        <svg x-show="copied" x-cloak width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" /></svg>
    </button>
    <span class="milled-sr-only" role="status" x-text="copied ? 'Code kopiert' : ''"></span>
    @endif
    <pre class="milled-code__pre" tabindex="0" data-language="{{ $language }}"><code x-ref="code">{!! $html !!}</code></pre>
</div>
