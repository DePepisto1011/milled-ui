/**
 * Milled - toast (Alpine-Komponente)
 */
import { pushToast, removeToast, toastTimeout, toastTimer, toastTone } from '../lib/feedback.js';

let nextToastId = 1;

/** Töne, die sofort angesagt werden (role="alert", assertive); alle anderen höflich (status, polite). */
const URGENT = ['danger', 'warning'];

/**
 * Toast-Speicher (globaler Alpine-Store "milledToast").
 * Eine Meldung erzeugen:  window.milledToast({ title: 'Gespeichert', tone: 'success' })   (variant gilt als alter Name weiter)
 *                    oder $dispatch('milled-toast', { title: '…' })
 *
 * Zeit: Standard 5 s, danger bleibt stehen (timeout 0), eine eigene Zahl gilt immer. Maus darüber oder Fokus darin hält die Zeit an
 * (pause/resume, WCAG 2.2.1). Ansage: Der Container hat zwei feste Live-Regionen (polite und assertive), in die jede neue Meldung
 * genau einmal geschrieben wird; die Meldungen selbst sind keine Live-Regionen (keine Doppel-Ansage, C3-49).
 */
export function toastStore() {
    const timers = new Map();

    return {
        items: [],
        max: 4,
        /** Text der beiden Live-Regionen im Container */
        announcement: { polite: '', assertive: '' },
        push({ title = '', message = '', tone, variant, timeout } = {}) {
            const resolved = toastTone({ tone, variant });
            const id = nextToastId;
            nextToastId += 1;
            const previous = this.items;
            this.items = pushToast(previous, { id, title, message, tone: resolved }, this.max);
            // Was aus der Liste fällt (mehr als max), räumt auch seinen Zeitgeber ab
            const kept = new Set(this.items.map((item) => item.id));
            previous.filter((item) => !kept.has(item.id)).forEach((item) => this.forget(item.id));
            const ms = toastTimeout(resolved, timeout);
            if (ms > 0) {
                timers.set(id, toastTimer(ms, () => this.dismiss(id)));
            }
            this.announce(resolved, [title, message].filter(Boolean).join('. '));
            return id;
        },
        dismiss(id) {
            this.forget(id);
            this.items = removeToast(this.items, id);
        },
        /** Zeit anhalten (reason: 'hover' oder 'focus'). */
        pause(id, reason = 'hover') {
            timers.get(id)?.pause(reason);
        },
        /** Zeit weiterlaufen lassen, sobald keine Ursache mehr besteht. */
        resume(id, reason = 'hover') {
            timers.get(id)?.resume(reason);
        },
        forget(id) {
            timers.get(id)?.cancel();
            timers.delete(id);
        },
        /** Neue Meldung genau einmal ansagen: erst leeren, dann schreiben (so wird auch derselbe Text erneut gelesen). */
        announce(tone, text) {
            const channel = URGENT.includes(tone) ? 'assertive' : 'polite';
            this.announcement[channel] = '';
            setTimeout(() => {
                this.announcement[channel] = text;
            }, 50);
        },
    };
}
