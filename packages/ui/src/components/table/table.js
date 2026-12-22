/**
 * Milled – table (Alpine-Komponente)
 */
import { readStored, writeStored } from '../../lib/storage.js';
import { onMorphed } from '../../lib/livewire.js';
import { matchesQuery, sortRows } from '../../lib/feedback.js';
import { columnKey, hiddenColumnsCss, rowMatchesFilters, selectionState, stripePattern, toggleSelection, toggleVisible, uniqueValues } from '../../lib/table.js';

/**
 * Tabelle: sortieren, suchen, filtern, Spalten ein-/ausblenden (arbeitet auf den vom Server gelieferten Zeilen).
 *
 * Zeilen auswählen (selectable = "multiple" oder "single"): Der Tabellenkopf bekommt ein Kästchen "Alle sichtbaren auswählen",
 * jede Zeile (<milled:tr key="…">) ein eigenes. Jede Änderung meldet das Ereignis milled-table-selection { id, keys, count } an window,
 * auf das z. B. <milled:action-bar table="…"> hört; milled-table-clear { id } hebt die Auswahl auf.
 *
 * @param {{remember?: string|null, selectable?: string, id?: string|null, striped?: boolean}} options
 *   remember = Schlüssel, unter dem die Spaltenauswahl im Browser gespeichert wird; selectable = '' | 'single' | 'multiple';
 *   id = Name der Tabelle in den Ereignissen; striped = jede zweite sichtbare Zeile bekommt data-stripe="odd"
 */
export function table({ remember = null, selectable = '', id = null, striped = false } = {}) {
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
        // Gewählte Zeilen (Schlüssel aus data-key)
        selected: [],
        init() {
            this.readColumns();
            this.assignKeys();
            this.visible = this.rows().length;
            this.restripe();
            this.$nextTick(() => this.updateScroll());
            // Neue oder ersetzte Zeilen (z. B. Livewire): Suche und Filter erneut anwenden, Auswahl bereinigen
            this.observer = new MutationObserver(() => this.rowsChanged());
            this.observer.observe(this.$refs.body, { childList: true });
            // Livewire-Morph ändert Zeilen oft an Ort und Stelle (kein childList) und stellt die Server-Reihenfolge wieder her:
            // die Sortierung erneut anwenden, damit Zeilen, Pfeil und aria-sort zusammenpassen (Befund C5-01)
            this.stopMorph = onMorphed(this.$el, () => this.afterMorph());
        },
        destroy() {
            this.observer?.disconnect();
            this.stopMorph?.();
        },
        rowsChanged() {
            this.revision++;
            this.assignKeys();
            this.pruneSelection();
            this.filter();
        },
        /** Nach einem Livewire-Update: Sortierung mit gleicher Richtung erneut anwenden, Suche/Filter/Auswahl nachziehen. */
        afterMorph() {
            const headCells = this.$refs.head?.querySelectorAll('tr:last-child > th').length ?? 0;
            if (this.sortIndex >= headCells) {
                // Die sortierte Spalte gibt es nicht mehr: Sortierung zurücksetzen (aria-sort zeigt dann "none")
                this.sortIndex = -1;
                this.direction = 'asc';
            }
            this.applySort();
            this.rowsChanged();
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
                return JSON.parse(readStored(`milled-table:${remember}`) ?? 'null')?.hidden ?? null;
            } catch {
                return null;
            }
        },
        saveHidden() {
            if (remember) {
                writeStored(`milled-table:${remember}`, JSON.stringify({ hidden: this.columns.filter((c) => !c.shown).map((c) => c.key) }));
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
            this.applySort();
        },
        /** Aktuelle Sortierung (sortIndex, direction) auf die Zeilen anwenden; ohne Sortierung bleibt die Reihenfolge des Servers. */
        applySort() {
            if (this.sortIndex < 0) {
                return;
            }
            const keyed = this.rows().map((el) => ({ el, value: this.cellValue(el, this.sortIndex) }));
            // Zeilen in der neuen Reihenfolge wieder einhängen (verschiebt, statt neu zu erzeugen).
            sortRows(keyed, this.direction).forEach(({ el }) => this.$refs.body.appendChild(el));
            this.restripe();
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
            this.restripe();
        },

        // ----- Zebra-Streifen -----
        restripe() {
            if (!striped) {
                return;
            }
            const rows = this.rows();
            stripePattern(rows.map((row) => row.hidden)).forEach((value, index) => {
                if (value === null) {
                    delete rows[index].dataset.stripe;
                } else {
                    rows[index].dataset.stripe = value;
                }
            });
        },

        // ----- Zeilen auswählen -----
        get tableId() {
            return id ?? this.uid;
        },
        get selectedCount() {
            return this.selected.length;
        },
        /** Zeilen ohne eigenen Schlüssel bekommen einen aus ihrer Reihenfolge (besser: key am <milled:tr>). */
        assignKeys() {
            this.rows().forEach((row, index) => {
                if (!row.dataset.key) {
                    row.dataset.key = `r${index}`;
                }
            });
        },
        visibleKeys() {
            return this.rows().filter((row) => !row.hidden).map((row) => row.dataset.key);
        },
        /** Zustand des Kopf-Kästchens: all | some | none (bezogen auf die sichtbaren Zeilen). */
        get headState() {
            return selectionState(this.visibleKeys(), this.selected);
        },
        isSelected(key) {
            return this.selected.includes(key);
        },
        toggleRow(key) {
            this.selected = toggleSelection(this.selected, key, selectable === 'single' ? 'single' : 'multiple');
            this.announceSelection();
        },
        toggleAll() {
            this.selected = toggleVisible(this.selected, this.visibleKeys());
            this.announceSelection();
        },
        clearSelection() {
            if (this.selected.length > 0) {
                this.selected = [];
                this.announceSelection();
            }
        },
        /** Eine Aktionsleiste hat "Auswahl aufheben" gedrückt. */
        onClear(detail) {
            if (!detail?.id || detail.id === this.tableId) {
                this.clearSelection();
            }
        },
        /** Zeilen, die es nicht mehr gibt (z. B. nach dem Neuladen), fliegen aus der Auswahl. */
        pruneSelection() {
            const existing = new Set(this.rows().map((row) => row.dataset.key));
            const next = this.selected.filter((key) => existing.has(key));
            if (next.length !== this.selected.length) {
                this.selected = next;
                this.announceSelection();
            }
        },
        announceSelection() {
            this.$dispatch('milled-table-selection', { id: this.tableId, keys: [...this.selected], count: this.selected.length });
        },
    };
}
