/**
 * Milled – toast (Alpine-Komponente)
 */
import { pushToast, removeToast } from '../lib/feedback.js';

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
