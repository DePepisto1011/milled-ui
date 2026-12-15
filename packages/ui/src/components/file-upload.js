/**
 * Milled – file upload (Alpine-Komponente)
 */
import { formatFileSize, validateFiles } from '../lib/calendar.js';

/** Datei-Upload mit Drag & Drop, Prüfung von Typ/Größe/Anzahl und Entfernen einzelner Dateien. */
export function fileUpload({ accept = '', maxSize = 0, max = 0, multiple = false } = {}) {
    // Die echten File-Objekte liegen außerhalb des reaktiven Zustands (Alpine würde sie sonst "verpacken",
    // und DataTransfer akzeptiert nur echte Dateien).
    let store = [];
    return {
        files: [],
        errors: [],
        dragging: false,
        syncing: false,
        size(bytes) {
            return formatFileSize(bytes);
        },
        browse() {
            this.$refs.input.click();
        },
        onChange() {
            if (this.syncing) {
                return;
            }
            this.add(Array.from(this.$refs.input.files), false);
        },
        onDrop(event) {
            this.dragging = false;
            this.add(Array.from(event.dataTransfer?.files ?? []), true);
        },
        add(incoming, writeBack) {
            const candidates = multiple ? [...store, ...incoming] : incoming.slice(0, 1);
            const { ok, errors } = validateFiles(candidates, { accept, maxSize, max });
            store = ok;
            this.errors = errors;
            this.files = ok.map((f) => ({ name: f.name, size: f.size }));
            // Bei Drop oder aussortierten Dateien muss das echte <input> nachgezogen werden.
            if (writeBack || ok.length !== incoming.length || multiple) {
                this.write();
            }
        },
        remove(index) {
            store = store.filter((_, i) => i !== index);
            this.files = store.map((f) => ({ name: f.name, size: f.size }));
            this.errors = [];
            this.write();
        },
        write() {
            const transfer = new DataTransfer();
            store.forEach((file) => transfer.items.add(file));
            this.syncing = true;
            this.$refs.input.files = transfer.files;
            this.$refs.input.dispatchEvent(new Event('change', { bubbles: true }));
            this.syncing = false;
        },
    };
}
