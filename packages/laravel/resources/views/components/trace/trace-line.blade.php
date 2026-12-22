{{--
    Milled – Schritt in einem Trace

    Eine Zeile mit Icon, Titel und optionaler Beschreibung (z. B. Dauer, Diff-Zahlen, Anzahl). Mit Slot detail klappt
    die Zeile auf (Knopf mit aria-expanded), mit href wird sie zum Link. Der Status steuert Icon und Farbe:
    ohne Status = erledigt, running = läuft (Ladekreis, schimmernder Titel), error = fehlgeschlagen, pending = noch offen (leerer Kreis).

    Props:
      icon         Icon-Name (bei running/error/pending ersetzt durch Ladekreis, Warnsymbol bzw. leeren Kreis)
      title        Titel des Schritts (alternativ der Slot)
      description  Zusatztext nach dem Titel, z. B. "14s" oder "+48 −12"
      status       done | running | error | pending (Standard: done)
      href         Adresse; macht die Zeile zum Link
      open         true = Detail beim Laden aufgeklappt
    Slots:
      default  Titel statt title
      detail   Inhalt beim Aufklappen (Text, Code-Block oder eine weitere Trace)
--}}
@props(['icon' => null, 'title' => null, 'description' => null, 'status' => 'done', 'href' => null, 'open' => false])

@php
    $status = in_array($status, ['done', 'running', 'error', 'pending'], true) ? $status : 'done';
    $hasDetail = isset($detail) && $detail->isNotEmpty();
    $detailId = 'milled-trace-'.substr(md5(uniqid('', true)), 0, 8);
    $statusText = in_array($status, ['running', 'error', 'pending'], true) ? __('milled::milled.trace.'.$status) : null;
@endphp

<li {{ $attributes->class(['milled-trace__item', "milled-trace__item--{$status}"]) }} @if ($hasDetail) x-data="{ open: @js((bool) $open) }" @endif>
    @php
        $tag = $hasDetail ? 'button' : ($href ? 'a' : 'div');
    @endphp
    <{{ $tag }}
        class="milled-trace__line"
        @if ($tag === 'button') type="button" aria-controls="{{ $detailId }}" aria-expanded="{{ $open ? 'true' : 'false' }}" x-bind:aria-expanded="open ? 'true' : 'false'" x-on:click="open = !open" @endif
        @if ($tag === 'a') href="{{ $href }}" @endif
    >
        <span class="milled-trace__icon" aria-hidden="true">
            @if ($status === 'running')
                <span class="milled-trace__spinner"></span>
            @elseif ($status === 'error')
                <milled:icon name="exclamation-circle" class="size-4" />
            @elseif ($status === 'pending')
                <span class="milled-trace__circle"></span>
            @elseif ($icon)
                <milled:icon :name="$icon" class="size-4" />
            @else
                <span class="milled-trace__dot"></span>
            @endif
        </span>
        <span class="milled-trace__title">{{ $title ?? $slot }}</span>
        @if ($description)<span class="milled-trace__description">{{ $description }}</span>@endif
        @if ($statusText)<span class="milled-sr-only">({{ $statusText }})</span>@endif
        @if ($hasDetail)
            <milled:icon name="chevron-right" class="milled-trace__chevron" x-bind:data-open="open ? 'true' : 'false'" />
        @elseif ($href)
            <milled:icon name="arrow-up-right" class="milled-trace__chevron" />
        @endif
    </{{ $tag }}>
    @if ($hasDetail)
        <div id="{{ $detailId }}" class="milled-trace__detail" x-show="open" @unless ($open) x-cloak @endunless>{{ $detail }}</div>
    @endif
</li>