/**
 * Milled – Alpine-Komponenten für Feedback & Daten (Toast, Tabelle)
 */
import { compareValues, matchesQuery, pushToast, removeToast, sortRows } from '../lib/feedback.js';
import { columnKey, hiddenColumnsCss, rowMatchesFilters, uniqueValues } from '../lib/table.js';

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

/**
 * Tabelle: sortieren, suchen, filtern, Spalten ein-/ausblenden (arbeitet auf den vom Server gelieferten Zeilen).
 *
 * @param {{remember?: string|null}} options  remember = Schlüssel, unter dem die Spaltenauswahl im Browser gespeichert wird
 */
export function table({ remember = null } = {}) {
    return {
        sortIndex: -1,
        direction: 'asc',
        query: '',
        visible: 0,
        uid: `t${Math.random().toString(36).slice(2, 8)}`,
        // Spalten aus dem Tabellenkopf: { index, key, label, hideable, shown }
        columns: [],
        // Gewählte Filterwerte je Spalten-Schlüssel
        filters: {},
        // Für den Schatten an fixierten Spalten: lässt sich nach links/rechts scrollen?
        canScrollStart: false,
        canScrollEnd: false,
        // Zählt hoch, wenn sich die Zeilen ändern (damit automatische Filter-Optionen neu berechnet werden)
        revision: 0,
        init() {
            this.readColumns();
            this.visible = this.rows().length;
            this.$nextTick(() => this.updateScroll());
            // Neue oder ersetzte Zeilen (z. B. Livewire): Suche und Filter erneut anwenden
            new MutationObserver(() => {
                this.revision++;
                this.filter();
            }).observe(this.$refs.body, { childList: true });
        },
        rows() {
            return Array.from(this.$refs.body?.querySelectorAll('tr[data-milled-row]') ?? []);
        },

        // ----- Spalten ein- und ausblenden -----
        readColumns() {
            const cells = Array.from(this.$refs.head?.querySelectorAll('tr:last-child > th') ?? []);
            const saved = this.savedHidden();
            this.columns = cells.map((th, index) => {
                const label = th.dataset.label ?? th.textContent.trim();
                const key = th.dataset.key ?? columnKey(label, index);
                const hideable = th.dataset.hideable !== 'false' && label !== '';
                const shown = !hideable || (saved ? !saved.includes(key) : th.dataset.hidden !== 'true');
                return { index, key, label, hideable, shown };
            });
        },
        hideableColumns() {
            return this.columns.filter((c) => c.hideable);
        },
        toggleColumn(key) {
            const column = this.columns.find((c) => c.key === key);
            // Mindestens eine Spalte bleibt sichtbar
            if (!column || (column.shown && this.columns.filter((c) => c.shown).length <= 1)) {
                return;
            }
            column.shown = !column.shown;
            this.saveHidden();
            this.$nextTick(() => this.updateScroll());
        },
        showAllColumns() {
            this.columns.forEach((c) => (c.shown = true));
            this.saveHidden();
            this.$nextTick(() => this.updateScroll());
        },
        hiddenCount() {
            return this.columns.filter((c) => !c.shown).length;
        },
        columnCss() {
            return hiddenColumnsCss(this.uid, this.columns.filter((c) => !c.shown).map((c) => c.index));
        },
        savedHidden() {
            if (!remember) {
                return null;
            }
            try {
                return JSON.parse(localStorage.getItem(`milled-table:${remember}`) ?? 'null')?.hidden ?? null;
            } catch {
                return null;
            }
        },
        saveHidden() {
            if (remember) {
                localStorage.setItem(`milled-table:${remember}`, JSON.stringify({ hidden: this.columns.filter((c) => !c.shown).map((c) => c.key) }));
            }
        },

        // ----- Filter -----
        columnIndex(key) {
            return this.columns.find((c) => c.key === key)?.index ?? -1;
        },
        // Wert einer Zelle für den Filter: data-filter an der Zelle, sonst ihr Text
        filterValue(row, key) {
            const cell = row.children[this.columnIndex(key)];
            return cell?.dataset.filter ?? cell?.textContent.trim() ?? '';
        },
        // Optionen eines Filters: vorgegebene oder automatisch alle Werte der Spalte (mit Anzahl)
        filterOptions(key, given = []) {
            this.revision;
            const counts = uniqueValues(this.rows().map((row) => this.filterValue(row, key)));
            if (!given.length) {
                return counts;
            }
            return given.map((o) => ({ ...o, count: counts.find((c) => c.value === o.value)?.count ?? 0 }));
        },
        isFiltered(key, value) {
            return this.filters[key]?.includes(value) ?? false;
        },
        toggleFilter(key, value) {
            const selected = this.filters[key] ?? [];
            this.filters[key] = selected.includes(value) ? selected.filter((v) => v !== value) : [...selected, value];
            this.filter();
        },
        clearFilter(key) {
            this.filters[key] = [];
            this.filter();
        },
        clearAll() {
            this.filters = {};
            this.query = '';
            this.filter();
        },
        filterCount(key) {
            return this.filters[key]?.length ?? 0;
        },
        activeFilters() {
            return Object.values(this.filters).reduce((sum, list) => sum + list.length, 0);
        },

        // ----- Fixierte Spalten: Schatten nur, wenn dahinter noch Inhalt ist -----
        updateScroll() {
            const el = this.$refs.scroll;
            if (el) {
                this.canScrollStart = el.scrollLeft > 1;
                this.canScrollEnd = el.scrollLeft + el.clientWidth < el.scrollWidth - 1;
            }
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
            const keys = Object.keys(this.filters);
            this.rows().forEach((row) => {
                const values = Object.fromEntries(keys.map((key) => [key, this.filterValue(row, key)]));
                const show = matchesQuery(row.textContent, this.query) && rowMatchesFilters(values, this.filters);
                row.hidden = !show;
                count += show ? 1 : 0;
            });
            this.visible = count;
        },
    };
}

export { compareValues };
