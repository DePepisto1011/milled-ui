/**
 * Milled – Alpine-Komponenten für Feedback & Daten (Toast, Tabelle)
 */
import { compareValues, matchesQuery, pushToast, removeToast, sortRows } from '../lib/feedback.js';

let nextToastId = 1;

/**
 * Toast-Speicher (globaler Alpine-Store "milledToast").
 * Eine Meldung erzeugen:  window.milledToast({ title: 'Gespeichert', variant: 'success' })
 *                    oder $dispatch('milled-toast', { title: '…' })
 */
export function toastStore() {
    return {
        items: [],
        max: 4,
        push({ title = '', message = '', variant = 'info', timeout = 5000 } = {}) {
            const id = nextToastId;
            nextToastId += 1;
            this.items = pushToast(this.items, { id, title, message, variant }, this.max);
            if (timeout > 0) {
                setTimeout(() => this.dismiss(id), timeout);
            }
            return id;
        },
        dismiss(id) {
            this.items = removeToast(this.items, id);
        },
    };
}

/** Tabelle: Spalten sortieren und Zeilen filtern (arbeitet auf den vom Server gelieferten Zeilen). */
export function table() {
    return {
        sortIndex: -1,
        direction: 'asc',
        query: '',
        visible: 0,
        init() {
            this.visible = this.rows().length;
        },
        rows() {
            return Array.from(this.$refs.body?.querySelectorAll('tr[data-milled-row]') ?? []);
        },
        cellValue(row, index) {
            const cell = row.children[index];
            return cell?.dataset.sort ?? cell?.textContent.trim() ?? '';
        },
        sortBy(index) {
            this.direction = this.sortIndex === index && this.direction === 'asc' ? 'desc' : 'asc';
            this.sortIndex = index;
            const keyed = this.rows().map((el) => ({ el, value: this.cellValue(el, index) }));
            // Zeilen in der neuen Reihenfolge wieder einhängen (verschiebt, statt neu zu erzeugen).
            sortRows(keyed, this.direction).forEach(({ el }) => this.$refs.body.appendChild(el));
        },
        ariaSort(index) {
            if (this.sortIndex !== index) {
                return 'none';
            }
            return this.direction === 'asc' ? 'ascending' : 'descending';
        },
        filter() {
            let count = 0;
            this.rows().forEach((row) => {
                const show = matchesQuery(row.textContent, this.query);
                row.hidden = !show;
                count += show ? 1 : 0;
            });
            this.visible = count;
        },
    };
}

export { compareValues };
