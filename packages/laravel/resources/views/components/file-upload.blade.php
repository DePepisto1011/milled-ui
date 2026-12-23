{{--
    Milled - Datei-Upload (Dropzone)

    Was: Fläche zum Ablegen oder Auswählen von Dateien mit Liste und Entfernen-Knopf.
    Das echte <input type="file"> ist verborgen und bekommt die Attribute (name, wire:model .).
    Die Prüfung läuft vor wire:model: Livewire lädt nur die angenommenen Dateien hoch, jede Auswahl genau einmal.
    Props:
      accept    erlaubte Typen, z. B. "image/*,.pdf"
      max-size  größte Dateigröße in Bytes (0 = unbegrenzt)
      max       höchste Dateianzahl (0 = unbegrenzt)
      multiple  true = mehrere Dateien
      title     Überschrift in der Fläche
      hint      Hinweistext darunter
      disabled  true = keine Auswahl und kein Ablegen möglich
      invalid   true = roter Rand (z. B. bei einem Fehler vom Server)
    Hinweis: Die Prüfung im Browser ist nur Komfort. Prüfe Dateien immer auch auf dem Server.
--}}
@props(['accept' => '', 'maxSize' => 0, 'max' => 0, 'multiple' => false, 'title' => __('milled::milled.upload.title'), 'hint' => null, 'disabled' => false, 'invalid' => false])

@php
    $disabled = \Milled\Props::bool($disabled);
    $invalid = \Milled\Props::bool($invalid);
@endphp

<div
    x-data="milledFileUpload({ accept: @js($accept), maxSize: {{ (int) $maxSize }}, max: {{ (int) $max }}, multiple: @js(\Milled\Props::bool($multiple)), disabled: @js($disabled) })"
>
    <div
        class="milled-dropzone"
        x-bind:class="{ 'milled-dropzone--active': dragging }"
        role="button"
        tabindex="{{ $disabled ? '-1' : '0' }}"
        @if ($disabled) aria-disabled="true" @endif
        @if ($invalid) data-invalid="true" @endif
        x-on:click="browse()"
        x-on:keydown.enter.prevent="browse()"
        x-on:keydown.space.prevent="browse()"
        x-on:dragenter.prevent="onDragEnter()"
        x-on:dragover.prevent
        x-on:dragleave.prevent="onDragLeave()"
        x-on:drop.prevent="onDrop($event)"
    >
        <svg class="milled-dropzone__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V5M7.5 9.5L12 5l4.5 4.5M4 16v2.5A1.5 1.5 0 005.5 20h13a1.5 1.5 0 001.5-1.5V16" /></svg>
        <span class="milled-dropzone__title">{{ $title }}</span>
        @if ($hint)
            <span class="milled-dropzone__hint">{{ $hint }}</span>
        @endif
    </div>
    <input type="file" hidden x-ref="input" x-on:change.capture="onChange($event)" @if ($accept) accept="{{ $accept }}" @endif @if ($multiple) multiple @endif @disabled($disabled) {{ $attributes }} />

    <template x-for="error in errors" x-bind:key="error">
        <p class="milled-error milled-filelist-errors" role="alert" x-text="error"></p>
    </template>

    <ul class="milled-filelist" aria-label="{{ __('milled::milled.upload.files') }}" aria-live="polite" x-show="files.length > 0" x-cloak>
        <template x-for="(file, index) in files" x-bind:key="file.name + index">
            <li class="milled-filelist__item">
                <span class="milled-filelist__name" x-text="file.name"></span>
                <span class="milled-filelist__size" x-text="size(file.size)"></span>
                {{-- Name mit Dateiname, damit mehrere Knöpfe unterscheidbar sind (Audit C2-61) --}}
                <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm milled-btn--icon" aria-label="{{ __('milled::milled.upload.remove') }}" x-bind:aria-label="@js(__('milled::milled.upload.remove')) + ': ' + file.name" x-on:click="remove(index)">
                    <svg class="milled-filelist__remove-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
                </button>
            </li>
        </template>
    </ul>
</div>
