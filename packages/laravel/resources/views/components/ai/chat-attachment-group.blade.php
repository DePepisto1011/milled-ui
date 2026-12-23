{{--
    Milled – Chat Attachment Group (mehrere Anhänge)

    Was: Die Anhänge einer Nachricht oder eines Eingabefelds nebeneinander. Mit stack liegen sie als Stapel übereinander (zwei lugen
         dahinter hervor, eine Zahl nennt die Menge); ein Klick auf den Stapel öffnet die Liste, „Einklappen“ legt sie wieder zusammen.
    Warum: Viele Anhänge sollen eine Nachricht nicht dominieren. Der Stapel ist ein Knopf (aria-expanded) mit der Anzahl im Namen.
           Solange er zu ist, sind die Anhänge darunter nicht bedienbar (inert); nach dem Öffnen steht der Fokus auf „Einklappen“,
           nach dem Einklappen wieder auf dem Stapel. Ohne count zählt Milled die Anhänge (auch nach Livewire-Updates).

    Props:
      stack  true = als Stapel zeigen (Standard: false = nebeneinander)
      count  Anzahl der Anhänge für Stapel-Zahl und Namen (Standard: gezählt)
      label  Zugänglicher Name der Gruppe (Standard: „Anhänge“)
    Slots:
      default  die <milled:chat-attachment>-Karten
--}}
@props(['stack' => false, 'count' => null, 'label' => null])

@php
    $count = $count !== null ? max(0, (int) $count) : null;
    $showLabel = __('milled::milled.ai.attachments_show');
@endphp

@if (\Milled\Props::bool($stack))
    <div {{ $attributes->class('milled-attach-group milled-attach-group--stack') }} role="group" aria-label="{{ $label ?? __('milled::milled.ai.attachments') }}" x-data="milledAttachmentGroup(@js(['count' => $count]))" data-open="false" x-bind:data-open="open ? 'true' : 'false'">
        <div class="milled-attach-group__items" x-ref="items" inert x-bind:inert="!open">{{ $slot }}</div>
        <button type="button" class="milled-attach-group__toggle" x-ref="toggle" aria-expanded="false" x-bind:aria-expanded="open ? 'true' : 'false'" aria-label="{{ $showLabel }}{{ $count !== null ? ' ('.$count.')' : '' }}" x-bind:aria-label="@js($showLabel) + ' (' + count + ')'" x-on:click="expand()"></button>
        <span class="milled-attach-group__count" aria-hidden="true" x-text="count">{{ $count }}</span>
        <button type="button" class="milled-btn milled-btn--ghost milled-btn--xs milled-attach-group__collapse" x-ref="collapse" x-cloak x-show="open" x-on:click="collapse()">{{ __('milled::milled.ai.attachments_hide') }}</button>
    </div>
@else
    <div {{ $attributes->class('milled-attach-group') }} role="group" aria-label="{{ $label ?? __('milled::milled.ai.attachments') }}">{{ $slot }}</div>
@endif
