/**
 * Milled - action-bar (Alpine-Komponente)
 */

/**
 * Schwebende Leiste für Aktionen, die zu einer Auswahl gehören (z. B. "Exportieren", "Löschen" bei gewählten Tabellenzeilen).
 *
 * Mit table hört sie auf milled-table-selection der Tabelle mit dieser id: Sie erscheint, sobald mindestens eine Zeile gewählt ist,
 * und zählt mit. "Auswahl aufheben" (und Esc in der Leiste) sendet milled-table-clear { id } an die Tabelle. Ohne table bestimmt
 * open den Zustand; von außen lässt sie sich mit dem Ereignis milled-action-bar { name, open } öffnen und schließen.
 *
 * @param {{table?: string|null, name?: string|null, open?: boolean}} options
 */
export function actionBar({ table = null, name = null, open = false } = {}) {
    return {
        open,
        count: 0,

        onSelection(detail) {
            if (!table || detail?.id !== table) {
                return;
            }
            this.count = detail.count ?? 0;
            this.open = this.count > 0;
        },

        onToggle(detail) {
            if (name && detail?.name === name) {
                this.open = detail.open ?? !this.open;
            }
        },

        clear() {
            if (table) {
                this.$dispatch('milled-table-clear', { id: table });
            } else {
                this.open = false;
            }
        },
    };
}
