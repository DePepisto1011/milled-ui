{{--
    Milled – Chat Attachment (Vorschau eines Anhangs)

    Was: Eine kleine Karte für eine Datei: Vorschaubild oder eine nach Dateiart getönte Kachel mit Symbol, Name, Typ (z. B. PDF-Dokument) und Größe; bei status queued steht "Wartet auf Upload". Je nach Zustand zeigt sie
         einen Fortschrittsbalken (wird hochgeladen) oder die Fehlermeldung mit „Erneut versuchen“. Dazu optional Herunterladen und Entfernen.
    Warum: Für das Eingabefeld (surface="composer") und für Nachrichten (surface="message"). Entfernen und Wiederholen lösen Ereignisse aus,
           auf die Livewire oder Alpine hören: milled-attachment-remove und milled-attachment-retry, jeweils mit { name: '…' }.
           Es wird nichts von fremden Servern geladen; ein Vorschaubild (src) kommt von dir.

    Props:
      name       Dateiname (Pflicht)
      size       Größe in Bytes (wird als „806 KB“ angezeigt)
      type       Dateityp als Endung oder MIME-Typ, z. B. "pdf" oder "image/png"; bestimmt Symbol und Typ-Anzeige (Standard: aus dem Namen)
      status     ready | queued | uploading | error (Standard: ready)
      progress   Fortschritt 0 bis 100 bei uploading
      error      Fehlermeldung bei error (Standard: „Fehlgeschlagen“)
      src        Adresse eines Vorschaubilds (nur bei Bildern)
      href       Adresse zum Herunterladen; mit Adresse erscheint ein Download-Knopf
      removable  true = Knopf zum Entfernen
      surface    composer | message (Standard: message)
--}}
@props(['name', 'size' => null, 'type' => null, 'status' => 'ready', 'progress' => 0, 'error' => null, 'src' => null, 'href' => null, 'removable' => false, 'surface' => 'message'])

@php
    $status = in_array($status, ['ready', 'queued', 'uploading', 'error'], true) ? $status : 'ready';
    $surface = $surface === 'composer' ? 'composer' : 'message';
    $extension = strtolower(ltrim((string) ($type ?: pathinfo($name, PATHINFO_EXTENSION)), '.'));
    $extension = str_contains($extension, '/') ? strtolower(substr($extension, strrpos($extension, '/') + 1)) : $extension;
    $isImage = in_array($extension, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'avif'], true);
    // Dateiart: bestimmt Symbol, Farbe der Kachel und den Typnamen
    $kind = match (true) {
        $isImage => 'image',
        $extension === 'pdf' => 'pdf',
        in_array($extension, ['csv', 'xls', 'xlsx', 'ods'], true) => 'spreadsheet',
        in_array($extension, ['zip', 'gz', 'tar', '7z', 'rar'], true) => 'archive',
        in_array($extension, ['doc', 'docx', 'odt', 'rtf'], true) => 'document',
        in_array($extension, ['txt', 'md'], true) => 'text',
        in_array($extension, ['mp3', 'wav', 'm4a', 'ogg', 'flac'], true) => 'audio',
        in_array($extension, ['mp4', 'mov', 'webm', 'avi', 'mkv'], true) => 'video',
        default => 'file',
    };
    $icon = ['image' => 'photo', 'spreadsheet' => 'table-cells', 'archive' => 'archive-box', 'audio' => 'musical-note', 'video' => 'film', 'file' => 'paper-clip'][$kind] ?? 'document-text';
    $progress = max(0, min(100, (int) $progress));
    $sizeText = $size !== null ? \Illuminate\Support\Number::fileSize((int) $size, precision: 0) : null;
    $meta = collect([$extension !== '' ? __('milled::milled.ai.attachment_kind_'.$kind) : null, $sizeText])->filter()->implode(' · ');
    $statusText = match ($status) {
        'queued' => __('milled::milled.ai.attachment_queued'),
        'uploading' => $progress.' % · '.__('milled::milled.ai.attachment_uploading'),
        'error' => $error ?? __('milled::milled.ai.attachment_error'),
        default => $meta,
    };
@endphp

<div {{ $attributes->class(['milled-attach', "milled-attach--{$surface}", "milled-attach--{$status}"]) }} data-attachment="{{ $name }}" data-kind="{{ $kind }}" x-data>
    <span class="milled-attach__preview" aria-hidden="true">
        @if ($isImage && $src)<img src="{{ $src }}" alt="" loading="lazy">@else<milled:icon :name="$icon" class="size-5" />@endif
    </span>
    <span class="milled-attach__info">
        <span class="milled-attach__name" title="{{ $name }}">{{ $name }}</span>
        <span class="milled-attach__meta" @if ($status === 'error') role="alert" @endif>{{ $statusText }}</span>
    </span>
    <span class="milled-attach__actions">
        @if ($status === 'error')
            <button type="button" class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon" aria-label="{{ __('milled::milled.ai.attachment_retry') }}" x-on:click="$dispatch('milled-attachment-retry', { name: @js($name) })"><milled:icon name="arrow-path" class="size-4" /></button>
        @elseif ($href && $status === 'ready')
            <a class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon" href="{{ $href }}" download aria-label="{{ __('milled::milled.ai.attachment_download') }}: {{ $name }}"><milled:icon name="arrow-down-tray" class="size-4" /></a>
        @endif
        @if ($removable)
            <button type="button" class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon" aria-label="{{ __('milled::milled.ai.attachment_remove') }}: {{ $name }}" x-on:click="$dispatch('milled-attachment-remove', { name: @js($name) })"><milled:icon name="x-mark" class="size-4" /></button>
        @endif
    </span>
    @if ($status === 'uploading')
        <span class="milled-attach__progress" role="progressbar" aria-label="{{ $name }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}"><span style="width: {{ $progress }}%"></span></span>
    @endif
</div>
