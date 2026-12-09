{{--
    Milled – Rich-Text-Editor

    Was: Einfacher Editor (Fett, Kursiv, Unterstrichen, Durchgestrichen, Überschrift, Listen, Zitat, Link).
    Der HTML-Text steht in einem versteckten Feld (name, wire:model … gehören dorthin).
    ACHTUNG: Der HTML-Text ist nicht bereinigt. Vor dem Speichern/Anzeigen serverseitig säubern
             (z. B. mit einem HTML-Purifier), sonst droht Cross-Site-Scripting.

    Props:
      value        Start-HTML
      placeholder  Platzhalter, solange der Editor leer ist
--}}
@props(['value' => '', 'placeholder' => 'Text eingeben …'])

<div class="milled-editor" x-data="milledEditor({ html: @js((string) $value) })">
    <div class="milled-editor__toolbar" role="toolbar" aria-label="Textformatierung">
        <button type="button" class="milled-editor__btn" aria-label="Fett" title="Fett" x-bind:aria-pressed="!!active.bold" x-on:click="run('bold')"><b>B</b></button>
        <button type="button" class="milled-editor__btn" aria-label="Kursiv" title="Kursiv" x-bind:aria-pressed="!!active.italic" x-on:click="run('italic')"><i>I</i></button>
        <button type="button" class="milled-editor__btn" aria-label="Unterstrichen" title="Unterstrichen" x-bind:aria-pressed="!!active.underline" x-on:click="run('underline')"><u>U</u></button>
        <button type="button" class="milled-editor__btn" aria-label="Durchgestrichen" title="Durchgestrichen" x-bind:aria-pressed="!!active.strikeThrough" x-on:click="run('strikeThrough')"><s>S</s></button>
        <span class="milled-editor__sep" role="separator"></span>
        <button type="button" class="milled-editor__btn" aria-label="Überschrift" title="Überschrift" x-bind:aria-pressed="active.block === 'h2'" x-on:click="block('h2')">H2</button>
        <button type="button" class="milled-editor__btn" aria-label="Zitat" title="Zitat" x-bind:aria-pressed="active.block === 'blockquote'" x-on:click="block('blockquote')">❝</button>
        <button type="button" class="milled-editor__btn" aria-label="Liste" title="Aufzählung" x-bind:aria-pressed="!!active.insertUnorderedList" x-on:click="run('insertUnorderedList')">• Liste</button>
        <button type="button" class="milled-editor__btn" aria-label="Nummerierte Liste" title="Nummerierte Liste" x-bind:aria-pressed="!!active.insertOrderedList" x-on:click="run('insertOrderedList')">1. Liste</button>
        <span class="milled-editor__sep" role="separator"></span>
        <button type="button" class="milled-editor__btn" aria-label="Link" title="Link einfügen" x-on:click="link()">Link</button>
        <button type="button" class="milled-editor__btn" aria-label="Formatierung entfernen" title="Formatierung entfernen" x-on:click="run('removeFormat')">⌫</button>
    </div>
    <div
        x-ref="content"
        class="milled-editor__content"
        contenteditable="true"
        role="textbox"
        aria-multiline="true"
        aria-label="Texteingabe"
        data-placeholder="{{ $placeholder }}"
        x-on:input="sync()"
        x-on:paste="onPaste($event)"
        x-on:keyup="refreshState()"
        x-on:mouseup="refreshState()"
    ></div>
    <textarea x-ref="hidden" hidden {{ $attributes }}>{{ $value }}</textarea>
</div>
