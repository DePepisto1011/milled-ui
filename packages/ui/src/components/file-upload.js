/**
 * Milled - file upload (Alpine-Komponente)
 */
import { formatFileSize, validateFiles } from '../lib/calendar.js';

/** Datei-Upload mit Drag & Drop, Prüfung von Typ/Größe/Anzahl und Entfernen einzelner Dateien. */
export function fileUpload({ accept = '', maxSize = 0, max = 0, multiple = false, disabled = false } = {}) {
    // Die echten File-Objekte liegen außerhalb des reaktiven Zustands (Alpine würde sie sonst "verpacken",
    // und DataTransfer akzeptiert nur echte Dateien).
    let store = [];
    return {
        files: [],
        errors: [],
        dragging: false,
        // dragenter/dragleave feuern auch beim Überfahren der Kinder (Icon, Text): ein Zähler verhindert das Flackern (Audit C2-62)
        depth: 0,
        syncing: false,
        disabled,
        size(bytes) {
            return formatFileSize(bytes);
        },
        browse() {
            if (!this.disabled) {
                this.$refs.input.click();
            }
        },
        /**
         * Auswahl im Dateidialog. Läuft in der Capture-Phase vor wire:model (Audit C2-60): Das native change-Ereignis wird
         * angehalten, die Dateien werden geprüft, und erst write() meldet die geprüfte Auswahl genau einmal weiter.
         * So lädt Livewire keine abgelehnten Dateien hoch und nichts doppelt.
         */
        onChange(event) {
            if (this.syncing) {
                return;
            }
            event?.stopImmediatePropagation();
            this.add(Array.from(this.$refs.input.files));
        },
        onDragEnter() {
            if (this.disabled) {
                return;
            }
            this.depth += 1;
            this.dragging = true;
        },
        onDragLeave() {
            this.depth = Math.max(0, this.depth - 1);
            this.dragging = this.depth > 0;
        },
        onDrop(event) {
            this.depth = 0;
            this.dragging = false;
            if (this.disabled) {
                return;
            }
            this.add(Array.from(event.dataTransfer?.files ?? []));
        },
        add(incoming) {
            const candidates = multiple ? [...store, ...incoming] : incoming.slice(0, 1);
            const { ok, errors } = validateFiles(candidates, { accept, maxSize, max });
            store = ok;
            this.errors = errors;
            this.files = ok.map((f) => ({ name: f.name, size: f.size }));
            this.write();
        },
        remove(index) {
            store = store.filter((_, i) => i !== index);
            this.files = store.map((f) => ({ name: f.name, size: f.size }));
            this.errors = [];
            this.write();
        },
        /** Die geprüfte Auswahl ins echte <input> schreiben und einmal change melden (wire:model, eigene Listener). */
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
