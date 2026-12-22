/**
 * Milled - action-bar (Alpine-Komponente)
 */
import { focusables, stepIndex } from '../../lib/focus.js';

/**
 * Schwebende Leiste für Aktionen, die zu einer Auswahl gehören (z. B. "Exportieren", "Löschen" bei gewählten Tabellenzeilen).
 *
 * Mit table hört sie auf milled-table-selection der Tabelle mit dieser id: Sie erscheint, sobald mindestens eine Zeile gewählt ist,
 * und zählt mit. "Auswahl aufheben" (und Esc in der Leiste) sendet milled-table-clear { id } an die Tabelle. Ohne table bestimmt
 * open den Zustand; von außen lässt sie sich mit dem Ereignis milled-action-bar { name, open } öffnen und schließen.
 * Jede Änderung meldet sie mit milled-action-bar-state { name, open } am window (aria-expanded am Auslöser, C3-59).
 * Verschwindet sie, während der Fokus in ihr liegt, springt er zur Tabelle (Kästchen "Alle auswählen") bzw. zum Auslöser (C3-54).
 *
 * @param {{table?: string|null, name?: string|null, open?: boolean}} options
 */
export function actionBar({ table = null, name = null, open = false } = {}) {
    let opener = null;

    return {
        open,
        count: 0,

        init() {
            this.$watch('open', (isOpen) => {
                if (!isOpen) {
                    this.returnFocus();
                }
                window.dispatchEvent(new CustomEvent('milled-action-bar-state', { detail: { name, open: isOpen } }));
            });
        },

        onSelection(detail) {
            if (!table || detail?.id !== table) {
                return;
            }
            this.count = detail.count ?? 0;
            this.open = this.count > 0;
        },

        onToggle(detail) {
            if (name && detail?.name === name) {
                opener = globalThis.document?.activeElement ?? null;
                this.open = detail.open ?? !this.open;
            }
        },

        clear() {
            // Fokus zuerst in Sicherheit bringen, dann verschwindet die Leiste
            this.returnFocus(true);
            if (table) {
                this.$dispatch('milled-table-clear', { id: table });
            } else {
                this.open = false;
            }
        },

        /** Liegt der Fokus in der Leiste (oder force), geht er zur Tabelle bzw. zum Auslöser statt auf <body>. */
        returnFocus(force = false) {
            const doc = globalThis.document;
            if (!doc || !this.$el) {
                return;
            }
            const active = doc.activeElement;
            if (!force && !this.$el.contains(active)) {
                return;
            }
            // Tabelle: das Kästchen "Alle auswählen" im Kopf (oder das erste Kästchen); sonst der Knopf, der die Leiste geöffnet hat
            const target = (table ? doc.getElementById(table)?.querySelector('[data-milled-select-all], thead input[type="checkbox"], input[type="checkbox"]') : null)
                ?? (opener?.isConnected ? opener : null);
            if (target && target !== active && this.$el.contains(active)) {
                target.focus?.();
            }
        },

        /** Pfeil links/rechts, Pos1, Ende: zwischen den Knöpfen der Leiste wechseln. */
        step(event, direction) {
            const items = focusables(this.$el.querySelector('.milled-action-bar__wrapper') ?? this.$el);
            const index = stepIndex(items.indexOf(globalThis.document?.activeElement), direction, items.length);
            if (index >= 0) {
                items[index].focus();
            }
        },
    };
}
