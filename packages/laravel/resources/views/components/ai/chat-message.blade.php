{{--
    Milled – Chat Message (Nachricht in einem KI-Chat)

    Was: Eine Nachricht des Nutzers (Blase rechts) oder des Assistenten (Avatar links, Text, optional Medien, Aktionen, Fußzeile).
    Warum: Zwei feste Layouts, damit alle Chats gleich aussehen. Der Inhalt (Slot default) ist gestaltet wie Fließtext:
           Absätze, Listen, Code und Links aus einer Markdown-Antwort sehen ohne weitere Klassen gut aus.
           Der Assistent kann auf einer Karte stehen (variant="card"), z. B. mit Denkspur, Antwort und Quellen.
           Mit time trägt der zugängliche Name die Zeit („Antwort des Assistenten, 14:05“), damit Nachrichten im Verlauf unterscheidbar sind.

    Props:
      role     user | assistant (Standard: assistant)
      variant  default | card; nur Assistent: ganze Antwort auf einer Karte (Standard: default)
      avatar   Bildadresse für den Avatar des Assistenten (ohne Angabe: Kürzel aus name)
      name     Kürzel im Avatar und Name über der Antwort, z. B. "KI" (Standard: „KI“ bzw. „AI“; über der Antwort nur, wenn angegeben)
      show-avatar  false = statt des Avatars leerer Platz gleicher Breite, für aufeinanderfolgende Antworten (Standard: true)
      time     Zeitangabe neben dem Namen, z. B. "14:05"
      label    Zugänglicher Name der Nachricht (Standard: „Deine Nachricht“ bzw. „Antwort des Assistenten“, mit time dahinter)
      key      Schlüssel für Livewire-Listen (wird wire:key)
    Slots:
      default  der Text der Nachricht
      media    Anhänge oder Bilder unter dem Text (nur Assistent)
      actions  Aktionen unter der Antwort, z. B. <milled:chat-message-actions> (nur Assistent)
      footer   weitere Zeile unter der Antwort, z. B. Quellen (nur Assistent)
--}}
@props(['role' => 'assistant', 'variant' => 'default', 'avatar' => null, 'name' => null, 'time' => null, 'label' => null, 'showAvatar' => true, 'key' => null])

@php
    $role = $role === 'user' ? 'user' : 'assistant';
    $showName = $name !== null || $time !== null;
    $name = $name ?? __('milled::milled.ai.avatar_fallback');
    $label = $label ?? (__($role === 'user' ? 'milled::milled.ai.message_user' : 'milled::milled.ai.message_assistant').($time ? ', '.$time : ''));
@endphp

@if ($role === 'user')
    <article {{ $attributes->class(['milled-chat-message', 'milled-chat-message--user']) }} @if ($key !== null) wire:key="{{ $key }}" @endif aria-label="{{ $label }}">
        <div class="milled-chat-message__bubble">
            <div class="milled-chat-message__content">{{ $slot }}</div>
        </div>
    </article>
@else
    <article {{ $attributes->class(['milled-chat-message', 'milled-chat-message--assistant', 'milled-chat-message--card' => $variant === 'card']) }} @if ($key !== null) wire:key="{{ $key }}" @endif aria-label="{{ $label }}">
        @if (\Milled\Props::bool($showAvatar))
            <milled:avatar :src="$avatar" :name="$name" size="sm" class="milled-chat-message__avatar" />
        @else
            <span class="milled-chat-message__avatar-spacer" aria-hidden="true"></span>
        @endif
        <div class="milled-chat-message__body">
            @if ($showName)
                <div class="milled-chat-message__name">{{ $name }}@if ($time)<span class="milled-chat-message__time">{{ $time }}</span>@endif</div>
            @endif
            <div class="milled-chat-message__content">{{ $slot }}</div>
            @isset($media)
                <div class="milled-chat-message__media">{{ $media }}</div>
            @endisset
            @isset($footer)
                <div class="milled-chat-message__footer">{{ $footer }}</div>
            @endisset
            @isset($actions)
                <div>{{ $actions }}</div>
            @endisset
        </div>
    </article>
@endif
