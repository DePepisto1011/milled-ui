/**
 * Milled - action-bar (Alpine-Komponente)
 */

/**
 * Schwebende Leiste für Aktionen, die zu einer Auswahl gehören (z. B. "Exportieren", "Löschen" bei gewählten Tabellenzeilen).
 *
 * Mit forTable hört sie auf milled-table-selection der Tabelle mit dieser id: Sie erscheint, sobald mindestens eine Zeile gewählt ist,
 * und zählt mit. "Auswahl aufheben" (und Esc in der Leiste) sendet milled-table-clear { id } an die Tabelle. Ohne forTable bestimmt
 * open den Zustand; von außen lässt sie sich mit dem Ereignis milled-action-bar { id, open } öffnen und schließen.
 *
 * @param {{forTable?: string|null, id?: string|null, open?: boolean}} options
 */
export function actionBar({ forTable = null, id = null, open = false } = {}) {
    return {
        open,
        count: 0,

        onSelection(detail) {
            if (!forTable || detail?.id !== forTable) {
                return;
            }
            this.count = detail.count ?? 0;
            this.open = this.count > 0;
        },

        onToggle(detail) {
            if (id && detail?.id === id) {
                this.open = detail.open ?? !this.open;
            }
        },

        clear() {
            if (forTable) {
                this.$dispatch('milled-table-clear', { id: forTable });
            } else {
                this.open = false;
            }
        },
    };
}
