{{--
    Milled – Rich-Text-Editor

    Was: Einfacher Editor mit Werkzeugleiste (Fett, Kursiv, Durchgestrichen, Überschrift, Zitat, Listen, Link, Formatierung entfernen). Der Text wird als
         Markdown gespeichert (Standard) oder als HTML. Im Markdown-Modus gibt es zusätzlich einen Schalter für den Markdown-Quelltext; gespeichert wird immer
         der Text im gewählten Format in einem versteckten Feld (name, wire:model … gehören dorthin).
    Warum: Markdown ist kurz, lesbar, gut zu versionieren und läuft durch Milled\Markdown sicher zur Ausgabe (<milled:rich-text>). Markdown kennt aber
           weder Unterstrichen noch Ausrichtung: Diese Werkzeuge gibt es nur im HTML-Modus (format="html"), dort mit Ausrichtung links, zentriert, rechts und
           Blocksatz. Der Markdown-Modus zeigt nur, was sich als Markdown speichern lässt, damit nichts beim Speichern verloren geht.
    ACHTUNG: Der Text aus dem Editor ist nicht bereinigt. Vor dem Anzeigen serverseitig ausgeben mit <milled:rich-text :content="$text" /> (bereinigt
             Markdown und HTML) oder selbst säubern, sonst droht Cross-Site-Scripting.

    Barrierefreiheit: Die Werkzeugleiste hat role="toolbar", jeder Knopf einen Namen und (bei Umschaltern) aria-pressed.

    Props:
      value        Start-Text im gewählten Format (Markdown oder HTML)
      format       markdown | html: Format des gespeicherten Textes (Standard: markdown)
      placeholder  Platzhalter, solange der Editor leer ist
      label        Zugänglicher Name des Textbereichs (Standard: Texteingabe)
--}}
@props(['value' => '', 'format' => 'markdown', 'placeholder' => __('milled::milled.editor.placeholder'), 'label' => __('milled::milled.editor.label')])

@php
    $format = $format === 'html' ? 'html' : 'markdown';
    $isMarkdown = $format === 'markdown';
    // HTML aus der Datenbank wird beim Start bereinigt; Markdown wird im Browser in die Bearbeitungsansicht umgewandelt (und dort maskiert)
    $start = $isMarkdown ? (string) $value : \Milled\Html::sanitize((string) $value, false);
@endphp

<div class="milled-editor" x-data="milledEditor({ start: @js($start), format: @js($format) })">
    {{-- Knöpfe zeigen ein Zeichen oder Icon; der Name für Screenreader steht als unsichtbarer Text daneben --}}
    <div class="milled-editor__toolbar" role="toolbar" aria-label="{{ __('milled::milled.editor.toolbar') }}">
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.bold') }}" x-bind:disabled="source" x-bind:aria-pressed="!!active.bold" x-on:click="run('bold')"><b aria-hidden="true">B</b><span class="milled-sr-only">{{ __('milled::milled.editor.bold') }}</span></button>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.italic') }}" x-bind:disabled="source" x-bind:aria-pressed="!!active.italic" x-on:click="run('italic')"><i aria-hidden="true">I</i><span class="milled-sr-only">{{ __('milled::milled.editor.italic') }}</span></button>
        @unless ($isMarkdown)
            <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.underline') }}" x-bind:aria-pressed="!!active.underline" x-on:click="run('underline')"><u aria-hidden="true">U</u><span class="milled-sr-only">{{ __('milled::milled.editor.underline') }}</span></button>
        @endunless
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.strike') }}" x-bind:disabled="source" x-bind:aria-pressed="!!active.strikeThrough" x-on:click="run('strikeThrough')"><s aria-hidden="true">S</s><span class="milled-sr-only">{{ __('milled::milled.editor.strike') }}</span></button>
        <span class="milled-editor__sep" role="separator"></span>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.heading') }}" x-bind:disabled="source" x-bind:aria-pressed="active.block === 'h2'" x-on:click="block('h2')"><span aria-hidden="true">H2</span><span class="milled-sr-only">{{ __('milled::milled.editor.heading') }}</span></button>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.quote') }}" x-bind:disabled="source" x-bind:aria-pressed="active.block === 'blockquote'" x-on:click="block('blockquote')"><span aria-hidden="true">“</span><span class="milled-sr-only">{{ __('milled::milled.editor.quote') }}</span></button>
        <span class="milled-editor__sep" role="separator"></span>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.bullets') }}" x-bind:disabled="source" x-bind:aria-pressed="!!active.insertUnorderedList" x-on:click="run('insertUnorderedList')"><milled:icon name="list-bullet" class="size-4" /><span class="milled-sr-only">{{ __('milled::milled.editor.bullets') }}</span></button>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.numbers') }}" x-bind:disabled="source" x-bind:aria-pressed="!!active.insertOrderedList" x-on:click="run('insertOrderedList')"><milled:icon name="numbered-list" class="size-4" /><span class="milled-sr-only">{{ __('milled::milled.editor.numbers') }}</span></button>
        @unless ($isMarkdown)
            <span class="milled-editor__sep" role="separator"></span>
            <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.align_left') }}" x-bind:aria-pressed="!!active.justifyLeft" x-on:click="run('justifyLeft')"><milled:icon name="milled:align-left" class="size-4" /><span class="milled-sr-only">{{ __('milled::milled.editor.align_left') }}</span></button>
            <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.align_center') }}" x-bind:aria-pressed="!!active.justifyCenter" x-on:click="run('justifyCenter')"><milled:icon name="milled:align-center" class="size-4" /><span class="milled-sr-only">{{ __('milled::milled.editor.align_center') }}</span></button>
            <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.align_right') }}" x-bind:aria-pressed="!!active.justifyRight" x-on:click="run('justifyRight')"><milled:icon name="milled:align-right" class="size-4" /><span class="milled-sr-only">{{ __('milled::milled.editor.align_right') }}</span></button>
            <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.align_justify') }}" x-bind:aria-pressed="!!active.justifyFull" x-on:click="run('justifyFull')"><milled:icon name="milled:align-justify" class="size-4" /><span class="milled-sr-only">{{ __('milled::milled.editor.align_justify') }}</span></button>
        @endunless
        <span class="milled-editor__sep" role="separator"></span>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.link') }}" x-bind:disabled="source" x-on:click="link()"><milled:icon name="link" class="size-4" /><span class="milled-sr-only">{{ __('milled::milled.editor.link') }}</span></button>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.clear') }}" x-bind:disabled="source" x-on:click="run('removeFormat')"><milled:icon name="milled:remove-format" class="size-4" /><span class="milled-sr-only">{{ __('milled::milled.editor.clear') }}</span></button>
        @if ($isMarkdown)
            <span class="milled-editor__sep milled-editor__sep--grow" role="separator"></span>
            <button type="button" class="milled-editor__btn milled-editor__btn--text" title="{{ __('milled::milled.editor.source') }}" x-bind:aria-pressed="source" x-on:click="toggleSource()"><milled:icon name="code-bracket" class="size-4" /><span aria-hidden="true">Markdown</span><span class="milled-sr-only">{{ __('milled::milled.editor.source') }}</span></button>
        @endif
    </div>
    <div
        x-ref="content"
        x-show="! source"
        class="milled-editor__content"
        contenteditable="true"
        role="textbox"
        aria-multiline="true"
        aria-label="{{ $label }}"
        data-placeholder="{{ $placeholder }}"
        x-on:input="sync()"
        x-on:paste="onPaste($event)"
        x-on:keyup="refreshState()"
        x-on:mouseup="refreshState()"
    ></div>
    @if ($isMarkdown)
        <textarea x-ref="source" x-show="source" x-cloak class="milled-editor__source" spellcheck="false" aria-label="{{ __('milled::milled.editor.source') }}" x-on:input="syncSource()"></textarea>
    @endif
    <textarea x-ref="hidden" hidden {{ $attributes }}>{{ $value }}</textarea>
</div>
