{{--
    Milled – Rich-Text-Editor

    Was: Einfacher Editor mit Werkzeugleiste. Der Text wird als Markdown gespeichert (Standard) oder als HTML, in einem versteckten Feld (name, wire:model … gehören dorthin).
         Welche Werkzeuge die Leiste zeigt, bestimmt tools; im Markdown-Modus gibt es zusätzlich einen Schalter für den Markdown-Quelltext.
    Warum: Markdown ist kurz, lesbar, gut zu versionieren und läuft durch Milled\Markdown sicher zur Ausgabe (<milled:rich-text>). Markdown kennt aber weder Unterstrichen,
           Hoch- und Tiefgestelltes, Markierung noch Ausrichtung: Diese Werkzeuge gibt es nur im HTML-Modus (format="html"). Im Markdown-Modus werden sie ausgeblendet,
           auch wenn sie in tools stehen, damit beim Speichern nichts verloren geht.
    ACHTUNG: Der Text aus dem Editor ist nicht bereinigt. Vor dem Anzeigen serverseitig ausgeben mit <milled:rich-text :content="$text" /> (bereinigt
             Markdown und HTML) oder selbst säubern, sonst droht Cross-Site-Scripting.

    Werkzeuge (tools), in der Reihenfolge, in der sie stehen sollen; "|" ist ein Trenner:
      heading     Auswahl Absatz / Überschrift 1–3 (man kommt jederzeit zum Absatz zurück)
      bold, italic, strike, code, link, clear (Formatierung entfernen), undo, redo
      bullet, ordered, blockquote
      Nur HTML-Modus: underline, subscript, superscript, highlight, align-left, align-center, align-right, align-justify
      Nur Markdown-Modus: source (Schalter für den Markdown-Quelltext)
    Beispiel: tools="heading|bold,italic,link|undo,redo"  oder  :tools="['bold', 'italic', '|', 'bullet']"

    Livewire: Die Bearbeitungsfläche und der Markdown-Quelltext füllt das Skript selbst; beide tragen wire:ignore, damit ein Render der Eltern-Komponente sie nicht leert.
              wire:model gehört an das versteckte Feld (über die Attribute des Editors) und läuft weiter.

    Barrierefreiheit: Die Werkzeugleiste hat role="toolbar" und ist ein einziger Tab-Stopp: Pfeil links/rechts wandern zwischen den Knöpfen,
                      Pos1/Ende springen an den Rand. Jeder Knopf hat einen Namen und (bei Umschaltern) aria-pressed.
                      Mit id zeigt <milled:field for> auf die Textfläche: Hilfe und Fehler werden verknüpft, das Label des Feldes ist ihr Name.

    Props:
      value        Start-Text im gewählten Format (Markdown oder HTML)
      format       markdown | html: Format des gespeicherten Textes (Standard: markdown)
      tools        Liste oder kommagetrennter Text der Werkzeuge (Standard: die üblichen des Formats ohne undo und redo, siehe oben)
      placeholder  Platzhalter, solange der Editor leer ist
      label        Zugänglicher Name des Textbereichs (Standard: das Label des umgebenden <milled:field>, sonst "Texteingabe")
      id           ID der Textfläche (damit <milled:field for> sie findet)
      invalid      true = roter Rahmen und aria-invalid
      required     true = aria-required an der Textfläche
--}}
@props(['value' => '', 'format' => 'markdown', 'tools' => null, 'placeholder' => __('milled::milled.editor.placeholder'), 'label' => null, 'id' => null, 'invalid' => false, 'required' => false])
@aware(['for' => null])

@php
    // Name der Textfläche (Audit C2-57): eigener Prop, sonst das Label des Feldes, das per for auf diese Fläche zeigt
    $fieldLabel = $id && $for === $id ? $__env->getConsumableComponentData('label') : null;
    $label = $label ?? (is_string($fieldLabel) && $fieldLabel !== '' ? $fieldLabel : __('milled::milled.editor.label'));
    $invalid = \Milled\Props::bool($invalid);
    $required = \Milled\Props::bool($required);
    // Nur der erste Knopf der Leiste ist per Tab erreichbar, die übrigen über die Pfeiltasten (Audit C2-56)
    $tabStop = true;
    $tabindex = function () use (&$tabStop): string {
        $value = $tabStop ? '0' : '-1';
        $tabStop = false;

        return $value;
    };
    $format = $format === 'html' ? 'html' : 'markdown';
    $isMarkdown = $format === 'markdown';
    // HTML aus der Datenbank wird beim Start bereinigt; Markdown wird im Browser in die Bearbeitungsansicht umgewandelt (und dort maskiert)
    $start = $isMarkdown ? (string) $value : \Milled\Html::sanitize((string) $value, false);

    // Knöpfe: Name => [Beschriftungsschlüssel, Zeichen oder Icon, gedrückt, Klick]
    $definitions = [
        'bold' => ['bold', '<b aria-hidden="true">B</b>', '!!active.bold', "run('bold')"],
        'italic' => ['italic', '<i aria-hidden="true">I</i>', '!!active.italic', "run('italic')"],
        'underline' => ['underline', '<u aria-hidden="true">U</u>', '!!active.underline', "run('underline')"],
        'strike' => ['strike', '<s aria-hidden="true">S</s>', '!!active.strikeThrough', "run('strikeThrough')"],
        'subscript' => ['subscript', 'milled:subscript', '!!active.subscript', "run('subscript')"],
        'superscript' => ['superscript', 'milled:superscript', '!!active.superscript', "run('superscript')"],
        'highlight' => ['highlight', 'milled:highlight', '!!active.mark', "mark('mark')"],
        'code' => ['code', 'code-bracket', '!!active.code', "mark('code')"],
        'bullet' => ['bullets', 'list-bullet', '!!active.insertUnorderedList', "run('insertUnorderedList')"],
        'ordered' => ['numbers', 'numbered-list', '!!active.insertOrderedList', "run('insertOrderedList')"],
        'blockquote' => ['quote', 'milled:blockquote', "active.block === 'blockquote'", "block('blockquote')"],
        'align-left' => ['align_left', 'milled:align-left', '!!active.justifyLeft', "run('justifyLeft')"],
        'align-center' => ['align_center', 'milled:align-center', '!!active.justifyCenter', "run('justifyCenter')"],
        'align-right' => ['align_right', 'milled:align-right', '!!active.justifyRight', "run('justifyRight')"],
        'align-justify' => ['align_justify', 'milled:align-justify', '!!active.justifyFull', "run('justifyFull')"],
        'link' => ['link', 'link', null, 'link()'],
        'clear' => ['clear', 'milled:remove-format', null, "run('removeFormat')"],
        'undo' => ['undo', 'arrow-uturn-left', null, "run('undo')"],
        'redo' => ['redo', 'arrow-uturn-right', null, "run('redo')"],
    ];
    $htmlOnly = ['underline', 'subscript', 'superscript', 'highlight', 'align-left', 'align-center', 'align-right', 'align-justify'];

    $defaults = $isMarkdown
        ? ['heading', '|', 'bold', 'italic', 'strike', 'code', '|', 'bullet', 'ordered', 'blockquote', '|', 'link', 'clear', 'source']
        : ['heading', '|', 'bold', 'italic', 'underline', 'strike', '|', 'bullet', 'ordered', 'blockquote', '|', 'align-left', 'align-center', 'align-right', 'align-justify', '|', 'link', 'clear'];

    $requested = $tools === null ? $defaults : (is_array($tools) ? $tools : preg_split('/[\s,]+/', str_replace('|', ' | ', (string) $tools), -1, PREG_SPLIT_NO_EMPTY));
    $requested = collect($requested)
        ->map(fn ($tool) => trim((string) $tool))
        ->filter(fn (string $tool) => $tool === '|' || $tool === 'heading' || isset($definitions[$tool]) || ($tool === 'source' && $isMarkdown))
        ->reject(fn (string $tool) => $isMarkdown && in_array($tool, $htmlOnly, true))
        ->values();

    // Trenner nur zwischen zwei Knöpfen: keine am Anfang oder Ende, keine doppelten; bei "source" schiebt ein Platzhalter ihn nach rechts
    $items = [];
    foreach ($requested as $tool) {
        if ($tool === '|' && ($items === [] || end($items) === '|')) {
            continue;
        }
        $items[] = $tool;
    }
    while ($items !== [] && end($items) === '|') {
        array_pop($items);
    }
@endphp

<div class="milled-editor" @if ($invalid) data-invalid="true" @endif x-data="milledEditor({ start: @js($start), format: @js($format) })">
    {{-- Knöpfe zeigen ein Zeichen oder Icon; der Name für Screenreader steht als unsichtbarer Text daneben --}}
    <div class="milled-editor__toolbar" role="toolbar" aria-label="{{ __('milled::milled.editor.toolbar') }}" x-ref="toolbar" x-on:keydown="onToolbarKey($event)" x-on:focusin="rove($event.target)">
        @foreach ($items as $tool)
            @if ($tool === '|')
                <span class="milled-editor__sep" role="separator"></span>
            @elseif ($tool === 'heading')
                <milled:dropdown class="milled-editor__block">
                    <x-slot:trigger>
                        <button type="button" class="milled-editor__btn milled-editor__btn--select" tabindex="{{ $tabindex() }}" aria-haspopup="menu" aria-label="{{ __('milled::milled.editor.block_format') }}" title="{{ __('milled::milled.editor.block_format') }}" x-bind:disabled="source">
                            <span x-text="{ p: @js(__('milled::milled.editor.paragraph')), h1: @js(__('milled::milled.editor.heading_level', ['level' => 1])), h2: @js(__('milled::milled.editor.heading_level', ['level' => 2])), h3: @js(__('milled::milled.editor.heading_level', ['level' => 3])) }[blockValue()]"></span>
                            <milled:icon name="chevron-down" />
                        </button>
                    </x-slot:trigger>
                    @foreach (['p' => __('milled::milled.editor.paragraph'), 'h1' => __('milled::milled.editor.heading_level', ['level' => 1]), 'h2' => __('milled::milled.editor.heading_level', ['level' => 2]), 'h3' => __('milled::milled.editor.heading_level', ['level' => 3])] as $blockKey => $blockText)
                        <milled:menu-item x-on:click="setBlock('{{ $blockKey }}')" x-bind:aria-current="blockValue() === '{{ $blockKey }}' ? 'true' : null">{{ $blockText }}<milled:icon name="check" class="milled-editor__check" x-show="blockValue() === '{{ $blockKey }}'" /></milled:menu-item>
                    @endforeach
                </milled:dropdown>
            @elseif ($tool === 'source')
                <span class="milled-editor__sep milled-editor__sep--grow" role="separator"></span>
                <button type="button" class="milled-editor__btn milled-editor__btn--text" tabindex="{{ $tabindex() }}" title="{{ __('milled::milled.editor.source') }}" x-bind:aria-pressed="source" x-on:click="toggleSource()"><milled:icon name="code-bracket-square" /><span aria-hidden="true">Markdown</span><span class="milled-sr-only">{{ __('milled::milled.editor.source') }}</span></button>
            @else
                @php([$toolLabel, $glyph, $pressed, $click] = $definitions[$tool])
                <button type="button" class="milled-editor__btn" tabindex="{{ $tabindex() }}" title="{{ __('milled::milled.editor.'.$toolLabel) }}" @if (! in_array($tool, $htmlOnly, true) || $isMarkdown) x-bind:disabled="source" @endif @if ($pressed) x-bind:aria-pressed="{!! $pressed !!}" @endif x-on:click="{!! $click !!}">
                    @if (str_starts_with($glyph, '<'))
                        {!! $glyph !!}
                    @else
                        <milled:icon :name="$glyph" />
                    @endif
                    <span class="milled-sr-only">{{ __('milled::milled.editor.'.$toolLabel) }}</span>
                </button>
            @endif
        @endforeach
    </div>
    <div
        x-ref="content"
        wire:ignore
        x-show="! source"
        @if ($id) id="{{ $id }}" @endif
        class="milled-editor__content"
        contenteditable="true"
        role="textbox"
        aria-multiline="true"
        aria-label="{{ $label }}"
        @if ($invalid) aria-invalid="true" @endif
        @if ($required) aria-required="true" @endif
        data-placeholder="{{ $placeholder }}"
        x-on:input="sync()"
        x-on:paste="onPaste($event)"
        x-on:keyup="refreshState()"
        x-on:mouseup="refreshState()"
    ></div>
    @if ($isMarkdown)
        <textarea x-ref="source" wire:ignore x-show="source" x-cloak class="milled-editor__source" spellcheck="false" aria-label="{{ __('milled::milled.editor.source') }}" x-on:input="syncSource()"></textarea>
    @endif
    <textarea x-ref="hidden" hidden {{ $attributes }}>{{ $value }}</textarea>
</div>
