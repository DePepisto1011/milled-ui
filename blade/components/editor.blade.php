{{--
    Milled – Rich-Text-Editor

    Einfacher Editor (Fett, Kursiv, Unterstrichen, Durchgestrichen, Überschrift, Listen, Zitat, Link).
    Der HTML-Text steht in einem versteckten Feld (name, wire:model … gehören dorthin).
    ACHTUNG: Der HTML-Text ist nicht bereinigt. Vor dem Speichern/Anzeigen serverseitig säubern
             (z. B. mit einem HTML-Purifier), sonst droht Cross-Site-Scripting.

    Barrierefreiheit: Die Werkzeugleiste hat role="toolbar", jeder Knopf einen Namen und (bei Umschaltern) aria-pressed.

    Props:
      value        Start-HTML
      placeholder  Platzhalter, solange der Editor leer ist
      label        Zugänglicher Name des Textbereichs (Standard: Texteingabe)
--}}
@props(['value' => '', 'placeholder' => 'Text eingeben …', 'label' => 'Texteingabe'])

<div class="milled-editor" x-data="milledEditor({ html: @js((string) $value) })">
    {{-- Knöpfe zeigen ein kurzes Zeichen; der Name für Screenreader steht als unsichtbarer Text daneben --}}
    <div class="milled-editor__toolbar" role="toolbar" aria-label="Textformatierung">
        <button type="button" class="milled-editor__btn" title="Fett" x-bind:aria-pressed="!!active.bold" x-on:click="run('bold')"><b aria-hidden="true">B</b><span class="milled-sr-only">Fett</span></button>
        <button type="button" class="milled-editor__btn" title="Kursiv" x-bind:aria-pressed="!!active.italic" x-on:click="run('italic')"><i aria-hidden="true">I</i><span class="milled-sr-only">Kursiv</span></button>
        <button type="button" class="milled-editor__btn" title="Unterstrichen" x-bind:aria-pressed="!!active.underline" x-on:click="run('underline')"><u aria-hidden="true">U</u><span class="milled-sr-only">Unterstrichen</span></button>
        <button type="button" class="milled-editor__btn" title="Durchgestrichen" x-bind:aria-pressed="!!active.strikeThrough" x-on:click="run('strikeThrough')"><s aria-hidden="true">S</s><span class="milled-sr-only">Durchgestrichen</span></button>
        <span class="milled-editor__sep" role="separator"></span>
        <button type="button" class="milled-editor__btn" title="Überschrift" x-bind:aria-pressed="active.block === 'h2'" x-on:click="block('h2')"><span>H2</span><span class="milled-sr-only"> Überschrift</span></button>
        <button type="button" class="milled-editor__btn" title="Zitat" x-bind:aria-pressed="active.block === 'blockquote'" x-on:click="block('blockquote')"><span aria-hidden="true">❝</span><span class="milled-sr-only">Zitat</span></button>
        <button type="button" class="milled-editor__btn" title="Aufzählung" x-bind:aria-pressed="!!active.insertUnorderedList" x-on:click="run('insertUnorderedList')"><span>• Liste</span><span class="milled-sr-only"> (Aufzählung)</span></button>
        <button type="button" class="milled-editor__btn" title="Nummerierte Liste" x-bind:aria-pressed="!!active.insertOrderedList" x-on:click="run('insertOrderedList')"><span>1. Liste</span><span class="milled-sr-only"> (nummeriert)</span></button>
        <span class="milled-editor__sep" role="separator"></span>
        <button type="button" class="milled-editor__btn" title="Link einfügen" x-on:click="link()"><span>Link</span><span class="milled-sr-only"> einfügen</span></button>
        <button type="button" class="milled-editor__btn" title="Formatierung entfernen" x-on:click="run('removeFormat')"><span aria-hidden="true">⌫</span><span class="milled-sr-only">Formatierung entfernen</span></button>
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
