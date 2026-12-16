{{--
    Milled – Prompt Input (Eingabefeld für Chats und Agenten)

    Was: Eine Karte mit wachsender Textfläche, Werkzeugleiste (Anhängen, eigene Aktionen) und Sende-Knopf. Enter sendet, Umschalt+Enter
         macht eine neue Zeile. Dateien lassen sich anhängen, ziehen oder einfügen; läuft eine Antwort, wird der Knopf zu „Stoppen“
         und (mit queue) können weitere Nachrichten in eine Warteschlange.
    Warum: Der Server meldet seinen Zustand nur über status (ready, submitting, streaming); Milled beobachtet data-status.
           Das Eingabefeld ist eine echte Textfläche: name, wire:model und alle weiteren wire:model-Angaben gehören ihr, alle anderen
           Attribute dem äußeren Rahmen. Liegt es in einem <form>, wird beim Senden das Formular abgeschickt (ohne selbst zu leeren);
           ohne Formular leert Milled das Feld selbst. Ereignisse an window: milled-prompt-submit { text, files, queued },
           milled-prompt-queue { text, files }, milled-prompt-stop. Vorschläge (prompt-suggestion) füllen das Feld über milled-prompt
           (mit for="id" am Vorschlag nur das Feld mit dieser id; id gehört dem äußeren Rahmen).

    Props:
      name         Name der Textfläche für Formulare (Standard: message)
      value        Startwert
      placeholder  Platzhalter (Standard: „Was möchtest du wissen?“)
      label        Zugänglicher Name der Textfläche (Standard: „Nachricht an den Assistenten“)
      status       ready | submitting | streaming | error (Standard: ready); streaming zeigt Stoppen, error färbt den Rand rot (die letzte
                   Antwort ist fehlgeschlagen; schreiben und senden bleibt möglich)
      size         sm | md | lg (Standard: md)
      variant      primary | secondary; secondary für eine Fläche, die schon einen Hintergrund hat (Standard: primary)
      layout       stacked | inline; inline = Aktionen, Textfläche und Senden in einer Zeile (Standard: stacked)
      rows         Mindestzeilen (Standard: 1)
      max-rows     höchstens so viele Zeilen wachsen, danach scrollt die Fläche (Standard: 8)
      submit-on-enter  false = Enter macht eine neue Zeile, gesendet wird mit Strg/Cmd+Enter (Standard: true)
      attach       true = Knopf „Datei anhängen“, Ziehen und Einfügen von Dateien (Standard: false)
      accept       erlaubte Dateitypen wie beim file-Feld, z. B. "image/*,.pdf"
      max-files    höchstens so viele Anhänge (0 = unbegrenzt)
      max-size     größte Dateigröße in Bytes (0 = unbegrenzt)
      queue        true = Nachrichten während einer laufenden Antwort in die Warteschlange legen (Standard: false)
      voice        true = Mikrofon-Knopf neben Senden: gedrückt halten nimmt auf, Loslassen beendet; der erkannte Text landet im Feld,
                   in der Werkzeugzeile läuft eine Welle mit dem Mikrofonpegel.
                   Nur sichtbar, wo der Browser Spracherkennung kann (Standard: false). Ereignisse: milled-prompt-voice-start, milled-prompt-voice-end { text }
      voice-lang   Sprache der Erkennung, z. B. de-DE (Standard: Sprache der Seite)
      disabled     true = Eingabe gesperrt
    Slots:
      actions  eigene Elemente links in der Werkzeugleiste, z. B. <milled:model-selector>
      footer   Zeile unter der Karte, z. B. ein Hinweis zur KI
--}}
@props(['name' => 'message', 'value' => '', 'placeholder' => null, 'label' => null, 'status' => 'ready', 'size' => 'md', 'variant' => 'primary', 'layout' => 'stacked', 'rows' => 1, 'maxRows' => 8, 'submitOnEnter' => true, 'attach' => false, 'accept' => '', 'maxFiles' => 0, 'maxSize' => 0, 'queue' => false, 'voice' => false, 'voiceLang' => '', 'disabled' => false])

@php
    $status = in_array($status, ['ready', 'submitting', 'streaming', 'error'], true) ? $status : 'ready';
    $size = in_array($size, ['sm', 'lg'], true) ? $size : 'md';
    $variant = $variant === 'secondary' ? 'secondary' : 'primary';
    $layout = $layout === 'inline' ? 'inline' : 'stacked';
    $options = ['submitOnEnter' => (bool) $submitOnEnter, 'maxRows' => (int) $maxRows, 'accept' => (string) $accept, 'maxFiles' => (int) $maxFiles, 'maxSize' => (int) $maxSize, 'queue' => (bool) $queue, 'voice' => (bool) $voice, 'voiceLang' => (string) $voiceLang];
    $id = 'milled-prompt-'.substr(md5(uniqid('', true)), 0, 8);
@endphp

<div {{ $attributes->whereDoesntStartWith('wire:model')->class(['milled-prompt-input', "milled-prompt-input--{$size}" => $size !== 'md', 'milled-prompt-input--secondary' => $variant === 'secondary', 'milled-prompt-input--inline' => $layout === 'inline', 'milled-prompt-input--error' => $status === 'error']) }}
    data-status="{{ $status }}"
    x-data="milledPromptInput(@js($options))"
    x-on:milled-prompt.window="(!$event.detail.target || $event.detail.target === $el.id) && fill($event.detail.text)"
    @if ($attach) x-on:dragover.prevent="dragging = true" x-on:dragleave.self="dragging = false" x-on:drop.prevent="onDrop($event)" @endif
>
    {{-- Warteschlange: Nachrichten, die nach der laufenden Antwort gesendet werden --}}
    @if ($queue)
        <ul class="milled-prompt-input__queue" x-show="queued.length > 0" x-cloak style="display: none" aria-label="{{ __('milled::milled.ai.prompt_queue') }}">
            <template x-for="(item, index) in queued" x-bind:key="index">
                <li>
                    <milled:icon name="clock" class="size-4 shrink-0" />
                    <span x-text="item.text"></span>
                    <button type="button" class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon" aria-label="{{ __('milled::milled.ai.prompt_queue_remove') }}" x-on:click="removeQueued(index)"><milled:icon name="x-mark" class="size-4" /></button>
                </li>
            </template>
        </ul>
    @endif

    <div class="milled-prompt-input__shell" x-bind:data-dragging="dragging ? 'true' : 'false'">
        @if ($attach)
            <ul class="milled-prompt-input__files" x-show="files.length > 0" x-cloak style="display: none" aria-label="{{ __('milled::milled.ai.attachments') }}">
                <template x-for="(file, index) in files" x-bind:key="file.name + file.size + index">
                    <li class="milled-attach milled-attach--composer">
                        <span class="milled-attach__preview" aria-hidden="true"><milled:icon name="paper-clip" class="size-5" /></span>
                        <span class="milled-attach__info">
                            <span class="milled-attach__name" x-text="file.name" x-bind:title="file.name"></span>
                            <span class="milled-attach__meta" x-text="fileSize(file.size)"></span>
                        </span>
                        <span class="milled-attach__actions">
                            <button type="button" class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon" x-bind:aria-label="@js(__('milled::milled.ai.attachment_remove')) + ': ' + file.name" x-on:click="removeFile(index)"><milled:icon name="x-mark" class="size-4" /></button>
                        </span>
                    </li>
                </template>
            </ul>
        @endif

        <textarea
            x-ref="field"
            id="{{ $id }}"
            name="{{ $name }}"
            rows="{{ max(1, (int) $rows) }}"
            class="milled-prompt-input__field milled-scrollbar"
            placeholder="{{ $placeholder ?? __('milled::milled.ai.prompt_placeholder') }}"
            aria-label="{{ $label ?? __('milled::milled.ai.prompt_label') }}"
            @disabled($disabled)
            x-on:input="onInput()"
            x-on:keydown="onKeydown($event)"
            @if ($attach) x-on:paste="onPaste($event)" @endif
            {{ $attributes->whereStartsWith('wire:model') }}
        >{{ $value }}</textarea>

        <div class="milled-prompt-input__toolbar">
            <div class="milled-prompt-input__tools">
                @if ($attach)
                    <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm milled-btn--icon" aria-label="{{ __('milled::milled.ai.prompt_attach') }}" @disabled($disabled) x-on:click="openPicker()"><milled:icon name="paper-clip" class="size-4" /></button>
                    <input x-ref="picker" type="file" name="{{ $name }}_files[]" multiple class="milled-sr-only" tabindex="-1" aria-hidden="true" @if ($accept) accept="{{ $accept }}" @endif x-on:change="onPick($event)">
                @endif
                @isset($actions){{ $actions }}@endisset
            </div>
                @if ($voice)
                    {{-- Wellenanzeige: zeigt den Mikrofonpegel, solange aufgenommen wird; symmetrisch, in der Mitte am höchsten --}}
                    <div x-ref="wave" class="milled-prompt-input__wave" x-show="listening" x-cloak style="display: none" data-live="false" aria-hidden="true">
                        @for ($bar = 0; $bar < 49; $bar++)<span></span>@endfor
                    </div>
                @endif
            <div class="milled-prompt-input__send">
                @if ($voice)
                    {{-- Halten zum Sprechen: Zeiger oder Leertaste/Enter gedrückt halten --}}
                    <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm milled-btn--icon milled-prompt-input__voice" x-show="voiceSupported" x-cloak style="display: none" aria-label="{{ __('milled::milled.ai.prompt_voice') }}" title="{{ __('milled::milled.ai.prompt_voice') }}" aria-pressed="false" x-bind:aria-pressed="listening ? 'true' : 'false'" data-listening="false" x-bind:data-listening="listening ? 'true' : 'false'" @disabled($disabled)
                        x-on:pointerdown.prevent="startVoice($event)" x-on:pointerup="stopVoice()" x-on:pointercancel="stopVoice()" x-on:contextmenu.prevent
                        x-on:keydown.space.prevent="! $event.repeat && startVoice()" x-on:keydown.enter.prevent="! $event.repeat && startVoice()" x-on:keyup.space="stopVoice()" x-on:keyup.enter="stopVoice()" x-on:blur="stopVoice()">
                        <milled:icon name="microphone" class="size-4" />
                    </button>
                    <span class="milled-sr-only" aria-live="polite" x-text="listening ? @js(__('milled::milled.ai.prompt_voice_active')) : ''"></span>
                @endif
                <button type="button" class="milled-btn milled-btn--primary milled-btn--sm milled-btn--icon" x-show="!showStop" aria-label="{{ __('milled::milled.ai.prompt_send') }}" x-bind:disabled="!canSend || {{ $disabled ? 'true' : 'false' }}" disabled x-on:click="submit()">
                    <span x-show="status !== 'submitting'"><milled:icon name="arrow-up" class="size-4" /></span>
                    <span x-show="status === 'submitting'" x-cloak style="display: none" class="milled-cot__spinner" aria-hidden="true"></span>
                </button>
                <button type="button" class="milled-btn milled-btn--secondary milled-btn--sm milled-btn--icon" x-show="showStop" x-cloak style="display: none" aria-label="{{ __('milled::milled.ai.prompt_stop') }}" x-on:click="stop()"><milled:icon name="stop" variant="solid" class="size-4" /></button>
            </div>
        </div>


        @if ($attach)
            <div class="milled-prompt-input__drop" aria-hidden="true">{{ __('milled::milled.ai.prompt_drop') }}</div>
        @endif
    </div>

    @if ($attach || $voice)
        <ul class="milled-prompt-input__errors" x-show="errors.length > 0" x-cloak style="display: none" role="alert">
            <template x-for="error in errors" x-bind:key="error"><li x-text="error"></li></template>
        </ul>
    @endif

    @isset($footer)<div class="milled-prompt-input__footer">{{ $footer }}</div>@endisset
</div>
