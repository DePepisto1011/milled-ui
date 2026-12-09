/**
 * Milled – Alpine-Komponenten für Pro-Inputs (Kalender, Datepicker, Timepicker, Editor, Datei-Upload)
 *
 * Was: Verhalten der komplexeren Eingaben. Die Rechenlogik steckt in lib/calendar.js (getestet).
 * Warum: Jeder Wert landet in einem versteckten Feld (publish), damit Formulare und Livewire ihn lesen können.
 *
 * Hinweis: Methoden statt "get"-Eigenschaften, weil die Objekte per Spread-Syntax zusammengesetzt werden
 *          und Spread Getter nur einmal auswertet.
 */
import {
    addDays, buildMonth, formatDate, formatFileSize, formatTime, isOutOfRange, minuteOptions,
    monthLabel, parseISODate, parseTime, shiftMonth, toISODate, validateFiles, weekdayLabels,
} from '../lib/calendar.js';
import { publish } from '../lib/publish.js';

/** Kalender: Monatsansicht mit Auswahl eines Tages und Tastatursteuerung. */
export function calendar({ value = '', min = '', max = '', locale = 'de-DE', weekStart = 1 } = {}) {
    const start = parseISODate(value) ?? new Date();
    return {
        value,
        min,
        max,
        locale,
        weekStart,
        year: start.getFullYear(),
        month: start.getMonth(),
        focused: value || toISODate(new Date()),
        today: toISODate(new Date()),
        weeks() {
            return buildMonth(this.year, this.month, this.weekStart);
        },
        title() {
            return monthLabel(this.year, this.month, this.locale);
        },
        weekdays() {
            return weekdayLabels(this.locale, this.weekStart);
        },
        isDisabled(iso) {
            return isOutOfRange(iso, this.min, this.max);
        },
        prevMonth() {
            Object.assign(this, shiftMonth(this.year, this.month, -1));
        },
        nextMonth() {
            Object.assign(this, shiftMonth(this.year, this.month, 1));
        },
        pick(iso) {
            if (this.isDisabled(iso)) {
                return;
            }
            this.value = iso;
            this.focused = iso;
            this.$dispatch('milled-calendar-select', { value: iso });
        },
        // Bewegt den Tastaturfokus auf einen Tag und blättert bei Bedarf in den passenden Monat.
        focusDay(iso) {
            this.focused = iso;
            const date = parseISODate(iso);
            if (date && (date.getFullYear() !== this.year || date.getMonth() !== this.month)) {
                this.year = date.getFullYear();
                this.month = date.getMonth();
            }
            this.$nextTick(() => this.$root.querySelector(`[data-iso="${iso}"]`)?.focus());
        },
        onKey(event) {
            const steps = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
            if (event.key in steps) {
                event.preventDefault();
                this.focusDay(addDays(this.focused, steps[event.key]));
            } else if (event.key === 'PageUp' || event.key === 'PageDown') {
                event.preventDefault();
                const moved = shiftMonth(this.year, this.month, event.key === 'PageUp' ? -1 : 1);
                this.focusDay(toISODate(new Date(moved.year, moved.month, 1)));
            }
        },
    };
}

/** Datepicker: Eingabefeld, das beim Öffnen einen Kalender zeigt. */
export function datePicker(options = {}) {
    const base = calendar(options);
    return {
        ...base,
        open: false,
        display() {
            return formatDate(this.value, this.locale);
        },
        toggle() {
            this.open ? this.close() : this.show();
        },
        show() {
            this.open = true;
            const date = parseISODate(this.value);
            if (date) {
                this.year = date.getFullYear();
                this.month = date.getMonth();
            }
            this.$nextTick(() => this.$root.querySelector(`[data-iso="${this.focused}"]`)?.focus());
        },
        close() {
            this.open = false;
        },
        pick(iso) {
            if (this.isDisabled(iso)) {
                return;
            }
            base.pick.call(this, iso);
            publish(this.$refs.hidden, iso);
            this.close();
        },
        clear() {
            this.value = '';
            publish(this.$refs.hidden, '');
            this.close();
        },
    };
}

/** Timepicker: Stunden- und Minutenspalte in einem aufklappenden Feld. */
export function timePicker({ value = '', step = 5 } = {}) {
    return {
        value,
        open: false,
        hours: Array.from({ length: 24 }, (_, i) => i),
        minutes: minuteOptions(step),
        hour() {
            return parseTime(this.value)?.hour ?? null;
        },
        minute() {
            return parseTime(this.value)?.minute ?? null;
        },
        display() {
            return this.value;
        },
        label(n) {
            return String(n).padStart(2, '0');
        },
        setHour(h) {
            this.value = formatTime(h, this.minute() ?? 0);
            publish(this.$refs.hidden, this.value);
        },
        setMinute(m) {
            this.value = formatTime(this.hour() ?? 0, m);
            publish(this.$refs.hidden, this.value);
        },
        clear() {
            this.value = '';
            publish(this.$refs.hidden, '');
            this.open = false;
        },
    };
}

/**
 * Rich-Text-Editor auf Basis von contenteditable.
 * Achtung: Der erzeugte HTML-Text ist NICHT bereinigt. Vor dem Speichern/Anzeigen serverseitig säubern.
 */
export function editor({ html = '' } = {}) {
    const commands = ['bold', 'italic', 'underline', 'strikeThrough', 'insertUnorderedList', 'insertOrderedList'];
    return {
        html,
        active: {},
        init() {
            this.$refs.content.innerHTML = this.html;
            document.addEventListener('selectionchange', () => this.refreshState());
        },
        refreshState() {
            if (!this.$refs.content?.contains(document.getSelection()?.anchorNode ?? null)) {
                return;
            }
            const state = {};
            commands.forEach((command) => (state[command] = document.queryCommandState(command)));
            state.block = String(document.queryCommandValue('formatBlock') || '').toLowerCase();
            this.active = state;
        },
        run(command, value = null) {
            this.$refs.content.focus();
            document.execCommand(command, false, value);
            this.sync();
        },
        block(tag) {
            // Zweiter Klick auf dieselbe Überschrift setzt wieder auf normalen Absatz zurück.
            this.run('formatBlock', this.active.block === tag ? 'p' : tag);
        },
        link() {
            const url = window.prompt('Link-Adresse (https://…)');
            // Nur harmlose Adressen zulassen (verhindert javascript:-Links).
            if (url && /^(https?:\/\/|mailto:|\/)/i.test(url.trim())) {
                this.run('createLink', url.trim());
            }
        },
        sync() {
            this.html = this.$refs.content.innerHTML;
            publish(this.$refs.hidden, this.html);
            this.refreshState();
        },
        onPaste(event) {
            // Eingefügter Text wird als reiner Text übernommen (kein fremdes Layout, keine Skripte).
            event.preventDefault();
            const text = event.clipboardData?.getData('text/plain') ?? '';
            document.execCommand('insertText', false, text);
        },
    };
}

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
