/**
 * Milled – Dateiart eines Anhangs (Chat Attachment, Prompt Input)
 *
 * Was: Bestimmt aus Dateiname oder MIME-Typ die Art einer Datei (pdf, image, spreadsheet …).
 * Warum: Die Art steuert Symbol, Tönung der Kachel und den Typnamen. <milled:chat-attachment> bestimmt sie auf dem Server,
 *        das Eingabefeld (prompt-input) für frisch angehängte Dateien im Browser. Beide müssen dieselbe Zuordnung haben (Befund C6-41),
 *        die Liste steht deshalb identisch in chat-attachment.blade.php.
 */

/** Endungen je Art (Reihenfolge wie im Blade-Gegenstück). */
export const ATTACHMENT_KINDS = {
    image: ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'avif'],
    pdf: ['pdf'],
    spreadsheet: ['csv', 'xls', 'xlsx', 'ods'],
    archive: ['zip', 'gz', 'tar', '7z', 'rar'],
    document: ['doc', 'docx', 'odt', 'rtf'],
    text: ['txt', 'md'],
    audio: ['mp3', 'wav', 'm4a', 'ogg', 'flac'],
    video: ['mp4', 'mov', 'webm', 'avi', 'mkv'],
};

/** Symbol je Art (Heroicons-Name), wie in chat-attachment.blade.php. */
export const ATTACHMENT_ICONS = {
    image: 'photo',
    pdf: 'document-text',
    spreadsheet: 'table-cells',
    archive: 'archive-box',
    document: 'document-text',
    text: 'document-text',
    audio: 'musical-note',
    video: 'film',
    file: 'paper-clip',
};

/**
 * Art einer Datei.
 * @param {string} name  Dateiname, z. B. "Angebot.pdf"
 * @param {string} [type] MIME-Typ oder Endung, z. B. "image/png" oder "pdf" (hat Vorrang vor dem Namen)
 * @returns {'image'|'pdf'|'spreadsheet'|'archive'|'document'|'text'|'audio'|'video'|'file'}
 */
export function attachmentKind(name, type = '') {
    let extension = String(type || '').trim().toLowerCase();
    if (extension === '') {
        const base = String(name ?? '');
        const dot = base.lastIndexOf('.');
        extension = dot > 0 ? base.slice(dot + 1).toLowerCase() : '';
    }
    extension = extension.replace(/^\./, '');
    if (extension.includes('/')) {
        extension = extension.slice(extension.lastIndexOf('/') + 1);
    }
    const kind = Object.keys(ATTACHMENT_KINDS).find((key) => ATTACHMENT_KINDS[key].includes(extension));
    return kind ?? 'file';
}
