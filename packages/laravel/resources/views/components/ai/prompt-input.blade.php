{{--
    Milled – Prompt Input (Eingabefeld für Chats und Agenten)

    Was: Eine Karte mit wachsender Textfläche, Werkzeugleiste (Anhängen, eigene Aktionen) und Sende-Knopf. Enter sendet, Umschalt+Enter
         macht eine neue Zeile (auf Touch-Tastaturen ist Enter immer eine neue Zeile). Dateien lassen sich anhängen, ziehen oder einfügen;
         läuft eine Antwort, wird der Knopf zu „Stoppen“ und (mit queue) können weitere Nachrichten in eine Warteschlange.
    Warum: Der Server meldet seinen Zustand nur über status; Milled beobachtet data-status. Verschwindet dabei der fokussierte Knopf,
           geht der Fokus in die Textfläche. Das Eingabefeld ist eine echte Textfläche: name, wire:model und alle weiteren
           wire:model-Angaben gehören ihr, alle anderen Attribute dem äußeren Rahmen. Liegt es in einem <form>, wird beim Senden das
           Formular abgeschickt (ohne selbst zu leeren); ohne Formular leert Milled das Feld selbst. Ereignisse an window:
           milled-prompt-submit { text, files, queued }, milled-prompt-queue { text, files }, milled-prompt-stop. Vorschläge
           (prompt-suggestion) füllen das Feld über milled-prompt (mit for="id" am Vorschlag nur das Feld mit dieser id; id gehört dem
           äußeren Rahmen).

    Props:
      name         Name der Textfläche für Formulare (Standard: message)
      value        Startwert
      placeholder  Platzhalter (Standard: „Was möchtest du wissen?“)
      label        Zugänglicher Name der Textfläche (Standard: „Nachricht an den Assistenten“)
      status       ready | submitted | streaming | error (Standard: ready); streaming zeigt Stoppen, error färbt den Rand rot (die letzte
                   Antwort ist fehlgeschlagen; schreiben und senden bleibt möglich). Veraltet, gilt noch eine Minor-Version: submitting (= submitted)
      error        Fehlertext unter der Karte (bei status error, Standard: „Die Antwort ist fehlgeschlagen.“); mit der Textfläche verknüpft
      size         sm | md | lg; die Knöpfe wachsen mit (xs, sm, md) (Standard: md)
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
      voice        true = Mikrofon-Knopf neben Senden: gedrückt halten nimmt auf, Loslassen beendet; kurz antippen schaltet die Aufnahme
                   ein und wieder aus. Der erkannte Text landet im Feld, in der Werkzeugzeile läuft eine Welle mit dem Mikrofonpegel.
                   Nur sichtbar, wo der Browser Spracherkennung kann (Standard: false). Ereignisse: milled-prompt-voice-start, milled-prompt-voice-end { text }
      voice-lang   Sprache der Erkennung, z. B. de-DE (Standard: Sprache der Seite)
      disabled     true = Eingabe gesperrt (auch Ziehen und Einfügen von Dateien)
    Slots:
      actions  eigene Elemente links in der Werkzeugleiste, z. B. <milled:model-selector>
      footer   Zeile unter der Karte, z. B. ein Hinweis zur KI
--}}
@props(['name' => 'message', 'value' => '', 'placeholder' => null, 'label' => null, 'status' => 'ready', 'error' => null, 'size' => 'md', 'variant' => 'primary', 'layout' => 'stacked', 'rows' => 1, 'maxRows' => 8, 'submitOnEnter' => true, 'attach' => false, 'accept' => '', 'maxFiles' => 0, 'maxSize' => 0, 'queue' => false, 'voice' => false, 'voiceLang' => '', 'disabled' => false])

@php
    if ($status === 'submitting') {
        \Milled\Props::deprecated('status="submitting"', 'status="submitted"');
    }
    $status = \Milled\Props::status($status, ['ready', 'submitted', 'streaming', 'error'], 'ready', ['submitting' => 'submitted']);
    $size = \Milled\Props::size($size, 'md', ['sm', 'md', 'lg']);
    // Knöpfe wachsen mit der Größe der Karte (Befund C6-15)
    $btn = ['sm' => 'xs', 'md' => 'sm', 'lg' => 'md'][$size];
    $variant = $variant === 'secondary' ? 'secondary' : 'primary';
    $layout = $layout === 'inline' ? 'inline' : 'stacked';
    $attach = \Milled\Props::bool($attach);
    $queue = \Milled\Props::bool($queue);
    $voice = \Milled\Props::bool($voice);
    $disabled = \Milled\Props::bool($disabled);
    $kinds = collect(['image', 'pdf', 'spreadsheet', 'archive', 'document', 'text', 'audio', 'video', 'file'])->mapWithKeys(fn ($kind) => [$kind => __('milled::milled.ai.attachment_kind_'.$kind)])->all();
    $options = ['submitOnEnter' => \Milled\Props::bool($submitOnEnter), 'maxRows' => (int) $maxRows, 'accept' => (string) $accept, 'maxFiles' => (int) $maxFiles, 'maxSize' => (int) $maxSize, 'queue' => $queue, 'voice' => $voice, 'voiceLang' => (string) $voiceLang, 'kinds' => $kinds];
    $id = \Milled\Milled::id('prompt', $attributes).'-field';
    $errorId = $id.'-error';
    $errorText = $status === 'error' ? ($error ?? __('milled::milled.ai.prompt_error')) : null;
    // Symbole je Dateiart wie bei <milled:chat-attachment> (lib/attachment.js)
    $fileIcons = ['photo', 'document-text', 'table-cells', 'archive-box', 'musical-note', 'film', 'paper-clip'];
@endphp

<div {{ $attributes->whereDoesntStartWith('wire:model')->class(['milled-prompt-input', "milled-prompt-input--{$size}" => $size !== 'md', 'milled-prompt-input--secondary' => $variant === 'secondary', 'milled-prompt-input--inline' => $layout === 'inline', 'milled-prompt-input--error' => $status === 'error']) }}
    data-status="{{ $status }}"
    x-data="milledPromptInput(@js($options))"
    x-on:milled-prompt.window="(!$event.detail.target || $event.detail.target === $el.id) && fill($event.detail.text)"
    @if ($attach) x-on:dragover="onDragOver($event)" x-on:dragleave.self="dragging = false" x-on:drop="onDrop($event)" @endif
>
    {{-- Warteschlange: Nachrichten, die nach der laufenden Antwort gesendet werden --}}
    @if ($queue)
        <ul class="milled-prompt-input__queue" x-ref="queue" x-cloak x-show="queued.length > 0" aria-label="{{ __('milled::milled.ai.prompt_queue') }}">
            <template x-for="item in queued" x-bind:key="item.id">
                <li>
                    <milled:icon name="clock" class="milled-prompt-input__queue-icon" />
                    <span x-text="item.text"></span>
                    <button type="button" class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon" x-bind:aria-label="@js(__('milled::milled.ai.prompt_queue_remove')) + ': ' + item.text" aria-label="{{ __('milled::milled.ai.prompt_queue_remove') }}" x-on:click="removeQueued(item.id, $el)"><milled:icon name="x-mark" /></button>
                </li>
            </template>
        </ul>
    @endif

    <div class="milled-prompt-input__shell" data-dragging="false" x-bind:data-dragging="dragging ? 'true' : 'false'">
        @if ($attach)
            <ul class="milled-prompt-input__files" x-ref="files" x-cloak x-show="files.length > 0" aria-label="{{ __('milled::milled.ai.attachments') }}">
                <template x-for="(file, index) in files" x-bind:key="file.name + file.size + index">
                    <li class="milled-attach milled-attach--composer" x-bind:data-kind="fileKind(file)">
                        <span class="milled-attach__preview" aria-hidden="true">
                            @foreach ($fileIcons as $fileIcon)
                                <milled:icon :name="$fileIcon" x-show="fileIcon(file) === '{{ $fileIcon }}'" />
                            @endforeach
                        </span>
                        <span class="milled-attach__info">
                            <span class="milled-attach__name" x-text="file.name" x-bind:title="file.name"></span>
                            <span class="milled-attach__meta" x-text="fileMeta(file)"></span>
                        </span>
                        <span class="milled-attach__actions">
                            <button type="button" class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon" x-bind:aria-label="@js(__('milled::milled.ai.attachment_remove')) + ': ' + file.name" x-on:click="removeFile(index, $el)"><milled:icon name="x-mark" /></button>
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
            @if ($errorText) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
            @disabled($disabled)
            x-bind:style="fieldStyle"
            x-on:input="onInput()"
            x-on:keydown="onKeydown($event)"
            @if ($attach) x-on:paste="onPaste($event)" @endif
            {{ $attributes->whereStartsWith('wire:model') }}
        >{{ $value }}</textarea>

        <div class="milled-prompt-input__toolbar">
            <div class="milled-prompt-input__tools">
                @if ($attach)
                    <button type="button" class="milled-btn milled-btn--ghost milled-btn--{{ $btn }} milled-btn--icon" aria-label="{{ __('milled::milled.ai.prompt_attach') }}" @disabled($disabled) x-on:click="openPicker()"><milled:icon name="paper-clip" /></button>
                    <input x-ref="picker" type="file" name="{{ $name }}_files[]" multiple class="milled-sr-only" tabindex="-1" aria-hidden="true" @if ($accept) accept="{{ $accept }}" @endif x-on:change="onPick($event)">
                @endif
                @isset($actions){{ $actions }}@endisset
            </div>
            @if ($voice)
                {{-- Wellenanzeige: zeigt den Mikrofonpegel, solange aufgenommen wird; symmetrisch, in der Mitte am höchsten.
                     wire:ignore: die Pegel setzt JavaScript, Livewire soll sie nicht zurücksetzen --}}
                <div x-ref="wave" class="milled-prompt-input__wave" wire:ignore x-cloak x-show="listening" data-live="false" x-bind:data-live="meterLive ? 'true' : 'false'" aria-hidden="true">
                    @for ($bar = 0; $bar < 49; $bar++)<span></span>@endfor
                </div>
            @endif
            <div class="milled-prompt-input__send" x-ref="send">
                @if ($voice)
                    {{-- Halten zum Sprechen (Zeiger oder Leertaste/Enter gedrückt halten), kurz antippen schaltet ein und aus --}}
                    <button type="button" class="milled-btn milled-btn--ghost milled-btn--{{ $btn }} milled-btn--icon milled-prompt-input__voice" x-cloak x-show="voiceSupported" aria-label="{{ __('milled::milled.ai.prompt_voice') }}" title="{{ __('milled::milled.ai.prompt_voice') }}" aria-pressed="false" x-bind:aria-pressed="listening ? 'true' : 'false'" data-listening="false" x-bind:data-listening="listening ? 'true' : 'false'" @disabled($disabled)
                        x-on:pointerdown.prevent="pressVoice($event)" x-on:pointerup="releaseVoice()" x-on:pointercancel="releaseVoice()" x-on:contextmenu.prevent
                        x-on:keydown.space.prevent="! $event.repeat && pressVoice()" x-on:keydown.enter.prevent="! $event.repeat && pressVoice()" x-on:keyup.space="releaseVoice()" x-on:keyup.enter="releaseVoice()" x-on:blur="stopVoice()">
                        <milled:icon name="microphone" />
                    </button>
                    <span class="milled-sr-only" aria-live="polite" x-text="listening ? @js(__('milled::milled.ai.prompt_voice_active')) : ''"></span>
                @endif
                <button type="button" class="milled-btn milled-btn--primary milled-btn--{{ $btn }} milled-btn--icon" x-show="!showStop" aria-label="{{ __('milled::milled.ai.prompt_send') }}" x-bind:aria-label="status === 'submitted' ? @js(__('milled::milled.ai.prompt_sending')) : @js(__('milled::milled.ai.prompt_send'))" x-bind:disabled="!canSend || {{ $disabled ? 'true' : 'false' }}" disabled x-on:click="submit()">
                    <span class="milled-prompt-input__send-icon" x-show="status !== 'submitted'"><milled:icon name="arrow-up" /></span>
                    <span class="milled-cot__spinner" x-cloak x-show="status === 'submitted'" aria-hidden="true"></span>
                </button>
                <button type="button" class="milled-btn milled-btn--secondary milled-btn--{{ $btn }} milled-btn--icon" x-cloak x-show="showStop" aria-label="{{ __('milled::milled.ai.prompt_stop') }}" x-on:click="stop()"><milled:icon name="stop" variant="solid" /></button>
            </div>
        </div>

        @if ($attach)
            <div class="milled-prompt-input__drop" aria-hidden="true">{{ __('milled::milled.ai.prompt_drop') }}</div>
        @endif
    </div>

    @if ($errorText)
        <p class="milled-prompt-input__error" id="{{ $errorId }}"><milled:icon name="exclamation-circle" variant="mini" />{{ $errorText }}</p>
    @endif

    @if ($attach || $voice)
        <ul class="milled-prompt-input__errors" x-cloak x-show="errors.length > 0" role="alert">
            <template x-for="error in errors" x-bind:key="error"><li x-text="error"></li></template>
        </ul>
    @endif

    @isset($footer)<div class="milled-prompt-input__footer">{{ $footer }}</div>@endisset
</div>
