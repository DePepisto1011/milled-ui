{{--
    Milled – Chat Attachment (Vorschau eines Anhangs)

    Was: Eine kleine Karte für eine Datei: Vorschaubild oder eine nach Dateiart getönte Kachel mit Symbol, Name, Typ (z. B. PDF-Dokument)
         und Größe; bei status ready (noch nicht hochgeladen) steht "Wartet auf Upload". Je nach Zustand zeigt sie einen
         Fortschrittsbalken (uploading) oder die Fehlermeldung mit „Erneut versuchen“. Dazu optional Herunterladen und Entfernen.
    Warum: Für das Eingabefeld (surface="composer") und für Nachrichten (surface="message"). Entfernen und Wiederholen lösen Ereignisse aus,
           auf die Livewire oder Alpine hören: milled-attachment-remove und milled-attachment-retry, jeweils mit { name: '…' }. Entfernt
           der Server den Anhang, geht der Fokus auf den nächsten Anhang (oder die Textfläche des Eingabefelds).
           Es wird nichts von fremden Servern geladen; ein Vorschaubild (src) kommt von dir. Die Dateiart bestimmt dieselbe Liste
           wie lib/attachment.js (Anhänge im Eingabefeld).

    Props:
      name       Dateiname (Pflicht)
      bytes      Größe in Bytes (wird als „806 KB“ angezeigt)
      size       veraltet (gilt noch eine Minor-Version): alter Name von bytes, nur mit einer Zahl
      type       Dateityp als Endung oder MIME-Typ, z. B. "pdf" oder "image/png"; bestimmt Symbol und Typ-Anzeige (Standard: aus dem Namen)
      status     ready | uploading | done | error (Standard: done). ready = gewählt, wartet auf den Upload; done = hochgeladen, verfügbar.
                 Veraltet, gilt noch eine Minor-Version: queued (= ready)
      progress   Fortschritt 0 bis 100 bei uploading
      error      Fehlermeldung bei error (Standard: „Fehlgeschlagen“)
      src        Adresse eines Vorschaubilds (nur bei Bildern)
      href       Adresse zum Herunterladen; mit Adresse erscheint ein Download-Knopf
      removable  true = Knopf zum Entfernen
      surface    composer | message (Standard: message)
      key        Schlüssel für Livewire-Listen (wird wire:key)
--}}
@props(['name', 'bytes' => null, 'size' => null, 'type' => null, 'status' => 'done', 'progress' => 0, 'error' => null, 'src' => null, 'href' => null, 'removable' => false, 'surface' => 'message', 'key' => null])

@php
    // size hieß früher die Dateigröße; im Paket ist size die Komponentengröße (Befund C6-13)
    if ($bytes === null && is_numeric($size)) {
        \Milled\Props::deprecated('size (Bytes)', 'bytes');
        $bytes = $size;
    }
    // Dateien-Vokabular (Vertrag 4.3). Früher hieß das Bereit-Sein ready und das Warten queued: queued wird ready
    if ($status === 'queued') {
        \Milled\Props::deprecated('status="queued"', 'status="ready"');
    }
    $status = \Milled\Props::status($status, ['ready', 'uploading', 'done', 'error'], 'done', ['queued' => 'ready']);
    $surface = $surface === 'composer' ? 'composer' : 'message';
    $extension = strtolower(ltrim((string) ($type ?: pathinfo($name, PATHINFO_EXTENSION)), '.'));
    $extension = str_contains($extension, '/') ? strtolower(substr($extension, strrpos($extension, '/') + 1)) : $extension;
    $isImage = in_array($extension, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'avif'], true);
    // Dateiart: bestimmt Symbol, Farbe der Kachel und den Typnamen (gleiche Liste wie lib/attachment.js)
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
    $sizeText = $bytes !== null ? \Illuminate\Support\Number::fileSize((int) $bytes, precision: 0) : null;
    $meta = collect([$extension !== '' ? __('milled::milled.ai.attachment_kind_'.$kind) : null, $sizeText])->filter()->implode(' · ');
    $statusText = match ($status) {
        'ready' => __('milled::milled.ai.attachment_queued'),
        'uploading' => $progress.' % · '.__('milled::milled.ai.attachment_uploading'),
        'error' => $error ?? __('milled::milled.ai.attachment_error'),
        default => $meta,
    };
@endphp

<div {{ $attributes->class(['milled-attach', "milled-attach--{$surface}", "milled-attach--{$status}"]) }} @if ($key !== null) wire:key="{{ $key }}" @endif data-status="{{ $status }}" data-attachment="{{ $name }}" data-kind="{{ $kind }}" x-data="milledAttachment">
    <span class="milled-attach__preview" aria-hidden="true">
        @if ($isImage && $src)<img src="{{ $src }}" alt="" loading="lazy">@else<milled:icon :name="$icon" />@endif
    </span>
    <span class="milled-attach__info">
        <span class="milled-attach__name" title="{{ $name }}">{{ $name }}</span>
        <span class="milled-attach__meta" @if ($status === 'error') role="alert" @endif>{{ $statusText }}</span>
    </span>
    <span class="milled-attach__actions">
        @if ($status === 'error')
            <button type="button" class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon" aria-label="{{ __('milled::milled.ai.attachment_retry') }}: {{ $name }}" x-on:click="retry(@js($name))"><milled:icon name="arrow-path" /></button>
        @elseif ($href && $status === 'done')
            <a class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon" href="{{ $href }}" download aria-label="{{ __('milled::milled.ai.attachment_download') }}: {{ $name }}"><milled:icon name="arrow-down-tray" /></a>
        @endif
        @if (\Milled\Props::bool($removable))
            <button type="button" class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon" aria-label="{{ __('milled::milled.ai.attachment_remove') }}: {{ $name }}" x-on:click="remove(@js($name))"><milled:icon name="x-mark" /></button>
        @endif
    </span>
    @if ($status === 'uploading')
        <span class="milled-attach__progress" role="progressbar" aria-label="{{ $name }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}" style="--milled-progress: {{ $progress }}%"><span></span></span>
    @endif
</div>
