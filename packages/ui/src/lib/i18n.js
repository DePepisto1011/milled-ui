/**
 * Milled – Texte im JavaScript (Deutsch und Englisch)
 *
 * Die Blade-Komponenten übersetzen über lang/{de,en}/milled.php. Für Meldungen, die erst im Browser entstehen
 * (z. B. Fehler beim Datei-Upload), steht hier das Gegenstück. Die Sprache kommt aus <html lang="…">, das Laravel-Apps
 * nach app.locale setzen; ohne Angabe gilt Deutsch, jede andere Sprache bekommt Englisch.
 */
const TEXTE = {
    de: {
        'upload.type': ':file: Dateityp nicht erlaubt.',
        'upload.size': ':file: zu groß (max. :max).',
        'upload.count': ':file: es sind höchstens :max Dateien erlaubt.',
        'voice.denied': 'Der Zugriff auf das Mikrofon ist nicht erlaubt.',
        'voice.error': 'Die Spracheingabe ist fehlgeschlagen.',
        'preset.code': 'Kein gültiger Preset-Code. Erwartet wird z. B. m1003100 oder ein geteilter Link.',
        'preset.json': 'Das ist kein gültiges JSON.',
        'preset.json_empty': 'Das JSON enthält kein Preset.',
        'preset.json_missing': 'Im JSON wurde kein Preset gefunden (erwartet: "preset" oder "code").',
        'preset.style_loaded': 'Style :name geladen.',
        'preset.loaded': 'Preset geladen.',
        'preset.imported': 'Preset importiert.',
        'preset.imported_named': 'Preset :name importiert.',
        'contrast.button': 'Text auf Primär-Buttons',
        'contrast.text': 'Primärfarbe als Text/Link auf dem Hintergrund',
        'contrast.ui': 'Primärfarbe als Rahmen/Schalter auf dem Hintergrund',
        'contrast.accent_button': 'Text auf Akzent-Buttons',
        'contrast.accent_text': 'Akzentfarbe als Text/Link auf dem Hintergrund',
        'contrast.accent_ui': 'Akzentfarbe als Rahmen/Schalter auf dem Hintergrund',
        'kanban.editing_on': 'Anpassen an: Spalten und Karten lassen sich bearbeiten',
        'kanban.editing_off': 'Anpassen aus',
        'kanban.column_added': 'Spalte hinzugefügt',
        'kanban.last_column': 'Die letzte Spalte kann nicht gelöscht werden',
        'kanban.cards_move_one': ':count Karte wandert nach „:target“.',
        'kanban.cards_move_many': ':count Karten wandern nach „:target“.',
        'kanban.column_deleted': 'Spalte gelöscht, :count Karten nach :target verschoben',
        'kanban.column_name': 'Name der Spalte',
        'kanban.card_title_label': 'Titel der Karte',
        'kanban.column_renamed': 'Spalte umbenannt in :title',
        'kanban.card_renamed': 'Karte umbenannt in :title',
        'kanban.card_added': ':title zu :column hinzugefügt',
        'kanban.card_deleted': ':title gelöscht',
        'kanban.card_restored': ':title wiederhergestellt',
        'kanban.card_moved': ':title verschoben nach :column, Position :position von :total',
        'kanban.column_moved': ':title an Position :position von :total',
        'code.copy_failed': 'Kopieren nicht möglich',
        'editor.link_prompt': 'Link-Adresse (https://…)',
    },
    en: {
        'upload.type': ':file: file type not allowed.',
        'upload.size': ':file: too large (max. :max).',
        'upload.count': ':file: at most :max files are allowed.',
        'voice.denied': 'Microphone access is not allowed.',
        'voice.error': 'Voice input failed.',
        'preset.code': 'Not a valid preset code. Expected e.g. m1003100 or a shared link.',
        'preset.json': 'This is not valid JSON.',
        'preset.json_empty': 'The JSON does not contain a preset.',
        'preset.json_missing': 'No preset found in the JSON (expected "preset" or "code").',
        'preset.style_loaded': 'Style :name loaded.',
        'preset.loaded': 'Preset loaded.',
        'preset.imported': 'Preset imported.',
        'preset.imported_named': 'Preset :name imported.',
        'contrast.button': 'Text on primary buttons',
        'contrast.text': 'Primary color as text/link on the background',
        'contrast.ui': 'Primary color as border/control on the background',
        'contrast.accent_button': 'Text on accent buttons',
        'contrast.accent_text': 'Accent color as text/link on the background',
        'contrast.accent_ui': 'Accent color as border/control on the background',
        'kanban.editing_on': 'Customize on: columns and cards can be edited',
        'kanban.editing_off': 'Customize off',
        'kanban.column_added': 'Column added',
        'kanban.last_column': 'The last column cannot be deleted',
        'kanban.cards_move_one': ':count card moves to “:target”.',
        'kanban.cards_move_many': ':count cards move to “:target”.',
        'kanban.column_deleted': 'Column deleted, :count cards moved to :target',
        'kanban.column_name': 'Column name',
        'kanban.card_title_label': 'Card title',
        'kanban.column_renamed': 'Column renamed to :title',
        'kanban.card_renamed': 'Card renamed to :title',
        'kanban.card_added': ':title added to :column',
        'kanban.card_deleted': ':title deleted',
        'kanban.card_restored': ':title restored',
        'kanban.card_moved': ':title moved to :column, position :position of :total',
        'kanban.column_moved': ':title at position :position of :total',
        'code.copy_failed': 'Copying is not possible',
        'editor.link_prompt': 'Link address (https://…)',
    },
};

/** Sprache der Seite: de oder en (ohne <html lang> Deutsch, andere Sprachen Englisch) */
export function language() {
    const lang = (globalThis.document?.documentElement?.lang || 'de').slice(0, 2).toLowerCase();
    return lang in TEXTE ? lang : 'en';
}

/**
 * Text zu einem Schlüssel, Platzhalter wie :name werden ersetzt.
 *
 * @param {string} key
 * @param {Object<string, string|number>} [params]
 * @param {string} [lang]  erzwungene Sprache (sonst die der Seite)
 */
export function t(key, params = {}, lang = language()) {
    let text = TEXTE[lang]?.[key] ?? TEXTE.de[key] ?? key;
    for (const [name, value] of Object.entries(params)) {
        text = text.replaceAll(`:${name}`, String(value));
    }
    return text;
}
