{{--
    Milled – Chat Sources (Gruppe von Quellen)

    Was: Mehrere Quellen als Chips hintereinander. Sind es mehr als max, zeigt ein Chip „+N weitere“, der den Rest einblendet
         und danach zu „Weniger anzeigen“ wird.
    Warum: Lange Quellenlisten sollen eine Antwort nicht dominieren. Jede Quelle kann auch ein eigenes Logo (image) haben. Die Quellen kommen als Liste, damit Milled sie zählen kann.

    Props:
      items  Liste der Quellen: [['title' => 'Laravel Docs', 'href' => 'https://…', 'description' => '…', 'icon' => null], …]
      max    so viele Quellen sind sofort sichtbar (Standard: 4); 0 = alle
      label  Zugänglicher Name der Gruppe (Standard: „Quellen“)
--}}
@props(['items' => [], 'max' => 4, 'label' => null])

@php
    $items = array_values((array) $items);
    $limit = (int) $max > 0 ? (int) $max : count($items);
    $hidden = max(0, count($items) - $limit);
@endphp

@if (count($items) > 0)
    <div {{ $attributes->class('milled-chat-sources') }} role="group" aria-label="{{ $label ?? __('milled::milled.ai.sources') }}" x-data="{ all: false }">
        @foreach ($items as $index => $item)
            {{-- Der Umschlag ist für das Layout unsichtbar (display: contents), damit die Chips gestaffelt einblenden --}}
            <span class="milled-chat-sources__item" @if ($index >= $limit) x-show="all" x-cloak @endif>
                <milled:chat-source :title="$item['title']" :href="$item['href'] ?? null" :description="$item['description'] ?? null" :icon="$item['icon'] ?? null" :image="$item['image'] ?? null" />
            </span>
        @endforeach
        @if ($hidden > 0)
            <button type="button" class="milled-chat-source milled-chat-source--more" x-on:click="all = !all" x-bind:aria-expanded="all ? 'true' : 'false'" aria-expanded="false">
                <span class="milled-chat-source__title" x-text="all ? @js(__('milled::milled.ai.sources_less')) : @js(__('milled::milled.ai.sources_more', ['count' => $hidden]))">{{ __('milled::milled.ai.sources_more', ['count' => $hidden]) }}</span>
            </button>
        @endif
    </div>
@endif
