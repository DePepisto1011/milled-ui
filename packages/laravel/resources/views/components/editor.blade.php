{{--
    Milled – Rich-Text-Editor

    Einfacher Editor (Fett, Kursiv, Unterstrichen, Durchgestrichen, Überschrift, Zitat, Listen, Ausrichtung, Link, Formatierung entfernen).
    Der HTML-Text steht in einem versteckten Feld (name, wire:model … gehören dorthin).
    ACHTUNG: Der HTML-Text ist nicht bereinigt. Vor dem Speichern/Anzeigen serverseitig säubern
             (z. B. mit einem HTML-Purifier), sonst droht Cross-Site-Scripting.

    Barrierefreiheit: Die Werkzeugleiste hat role="toolbar", jeder Knopf einen Namen und (bei Umschaltern) aria-pressed.

    Props:
      value        Start-HTML
      placeholder  Platzhalter, solange der Editor leer ist
      label        Zugänglicher Name des Textbereichs (Standard: Texteingabe)
--}}
@props(['value' => '', 'placeholder' => __('milled::milled.editor.placeholder'), 'label' => __('milled::milled.editor.label')])

<div class="milled-editor" x-data="milledEditor({ html: @js((string) $value) })">
    {{-- Knöpfe zeigen ein Zeichen oder Icon; der Name für Screenreader steht als unsichtbarer Text daneben --}}
    <div class="milled-editor__toolbar" role="toolbar" aria-label="{{ __('milled::milled.editor.toolbar') }}">
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.bold') }}" x-bind:aria-pressed="!!active.bold" x-on:click="run('bold')"><b aria-hidden="true">B</b><span class="milled-sr-only">{{ __('milled::milled.editor.bold') }}</span></button>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.italic') }}" x-bind:aria-pressed="!!active.italic" x-on:click="run('italic')"><i aria-hidden="true">I</i><span class="milled-sr-only">{{ __('milled::milled.editor.italic') }}</span></button>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.underline') }}" x-bind:aria-pressed="!!active.underline" x-on:click="run('underline')"><u aria-hidden="true">U</u><span class="milled-sr-only">{{ __('milled::milled.editor.underline') }}</span></button>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.strike') }}" x-bind:aria-pressed="!!active.strikeThrough" x-on:click="run('strikeThrough')"><s aria-hidden="true">S</s><span class="milled-sr-only">{{ __('milled::milled.editor.strike') }}</span></button>
        <span class="milled-editor__sep" role="separator"></span>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.heading') }}" x-bind:aria-pressed="active.block === 'h2'" x-on:click="block('h2')"><span aria-hidden="true">H2</span><span class="milled-sr-only">{{ __('milled::milled.editor.heading') }}</span></button>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.quote') }}" x-bind:aria-pressed="active.block === 'blockquote'" x-on:click="block('blockquote')"><span aria-hidden="true">“</span><span class="milled-sr-only">{{ __('milled::milled.editor.quote') }}</span></button>
        <span class="milled-editor__sep" role="separator"></span>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.bullets') }}" x-bind:aria-pressed="!!active.insertUnorderedList" x-on:click="run('insertUnorderedList')"><milled:icon name="list-bullet" class="size-4" /><span class="milled-sr-only">{{ __('milled::milled.editor.bullets') }}</span></button>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.numbers') }}" x-bind:aria-pressed="!!active.insertOrderedList" x-on:click="run('insertOrderedList')"><milled:icon name="numbered-list" class="size-4" /><span class="milled-sr-only">{{ __('milled::milled.editor.numbers') }}</span></button>
        <span class="milled-editor__sep" role="separator"></span>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.align_left') }}" x-bind:aria-pressed="!!active.justifyLeft" x-on:click="run('justifyLeft')"><milled:icon name="milled:align-left" class="size-4" /><span class="milled-sr-only">{{ __('milled::milled.editor.align_left') }}</span></button>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.align_center') }}" x-bind:aria-pressed="!!active.justifyCenter" x-on:click="run('justifyCenter')"><milled:icon name="milled:align-center" class="size-4" /><span class="milled-sr-only">{{ __('milled::milled.editor.align_center') }}</span></button>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.align_right') }}" x-bind:aria-pressed="!!active.justifyRight" x-on:click="run('justifyRight')"><milled:icon name="milled:align-right" class="size-4" /><span class="milled-sr-only">{{ __('milled::milled.editor.align_right') }}</span></button>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.align_justify') }}" x-bind:aria-pressed="!!active.justifyFull" x-on:click="run('justifyFull')"><milled:icon name="milled:align-justify" class="size-4" /><span class="milled-sr-only">{{ __('milled::milled.editor.align_justify') }}</span></button>
        <span class="milled-editor__sep" role="separator"></span>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.link') }}" x-on:click="link()"><milled:icon name="link" class="size-4" /><span class="milled-sr-only">{{ __('milled::milled.editor.link') }}</span></button>
        <button type="button" class="milled-editor__btn" title="{{ __('milled::milled.editor.clear') }}" x-on:click="run('removeFormat')"><milled:icon name="milled:remove-format" class="size-4" /><span class="milled-sr-only">{{ __('milled::milled.editor.clear') }}</span></button>
    </div>
    <div
        x-ref="content"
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
    <textarea x-ref="hidden" hidden {{ $attributes }}>{{ $value }}</textarea>
</div>
