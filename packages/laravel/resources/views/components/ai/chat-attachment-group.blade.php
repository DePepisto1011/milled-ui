{{--
    Milled – Chat Attachment Group (mehrere Anhänge)

    Was: Die Anhänge einer Nachricht oder eines Eingabefelds nebeneinander. Mit stack liegen sie als Stapel übereinander (zwei lugen
         dahinter hervor, eine Zahl nennt die Menge); ein Klick auf den Stapel öffnet die Liste, „Einklappen“ legt sie wieder zusammen.
    Warum: Viele Anhänge sollen eine Nachricht nicht dominieren. Der Stapel ist ein Knopf (aria-expanded) mit der Anzahl im Namen.

    Props:
      stack  true = als Stapel zeigen (Standard: false = nebeneinander)
      label  Zugänglicher Name der Gruppe (Standard: „Anhänge“)
    Slots:
      default  die <milled:chat-attachment>-Karten
--}}
@props(['stack' => false, 'label' => null])

@if ($stack)
    <div {{ $attributes->class('milled-attach-group milled-attach-group--stack') }} role="group" aria-label="{{ $label ?? __('milled::milled.ai.attachments') }}" x-data="{ open: false, count: 0 }" x-init="count = $el.querySelectorAll('.milled-attach').length" x-bind:data-open="open ? 'true' : 'false'" data-open="false">
        {{ $slot }}
        <button type="button" class="milled-attach-group__toggle" aria-expanded="false" x-bind:aria-expanded="open ? 'true' : 'false'" x-bind:aria-label="@js(__('milled::milled.ai.attachments_show')) + ' (' + count + ')'" aria-label="{{ __('milled::milled.ai.attachments_show') }}" x-on:click="open = true"></button>
        <span class="milled-attach-group__count" aria-hidden="true" x-text="count"></span>
        <button type="button" class="milled-btn milled-btn--ghost milled-btn--xs" x-show="open" x-cloak style="display: none" x-on:click="open = false">{{ __('milled::milled.ai.attachments_hide') }}</button>
    </div>
@else
    <div {{ $attributes->class('milled-attach-group') }} role="group" aria-label="{{ $label ?? __('milled::milled.ai.attachments') }}">{{ $slot }}</div>
@endif
