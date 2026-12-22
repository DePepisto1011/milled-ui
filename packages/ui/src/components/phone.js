/**
 * Milled – phone (Alpine-Komponente)
 */
import { countryList, formatNational, splitE164, toE164 } from '../lib/phone.js';
import { boundValue } from '../lib/forms.js';
import { bindHidden, publish } from '../lib/publish.js';
import { edgeActive, moveActive } from '../lib/select-menu.js';

/** Phone: Länderauswahl plus Nummernfeld. Der Wert (E.164) steht im versteckten Feld. */
export function phone({ value = '', country = '', countries = null, first = [] } = {}) {
    // Ländernamen in der Sprache der Seite (<html lang>), z. B. Germany statt Deutschland
    const list = countryList(countries, first, document.documentElement.lang || 'de');
    const parsed = splitE164(value, list.map((c) => c.code));
    const start = parsed?.country ?? (list.some((c) => c.code === String(country).toUpperCase()) ? String(country).toUpperCase() : '');
    return {
        list,
        country: start,
        number: parsed ? formatNational(parsed.national) : value,
        open: false,
        query: '',
        active: 0,
        // wire:model sitzt am versteckten Feld (E.164): Startwert und Livewire-Updates von dort übernehmen.
        // Nur bei echter Abweichung, damit eine angefangene Eingabe nicht umformatiert wird.
        init() {
            const read = () => {
                const value = boundValue(this.$refs.hidden);
                if (value === toE164(this.number.trim(), this.country)) {
                    return;
                }
                const found = splitE164(value, this.list.map((c) => c.code));
                if (found) {
                    this.country = found.country;
                    this.number = formatNational(found.national);
                } else {
                    this.number = value;
                }
            };
            this.stopHidden = bindHidden(this.$root, this.$refs.hidden, () => {
                read();
                this.$nextTick(read);
            });
        },
        destroy() {
            this.stopHidden?.();
        },
        selected() {
            return this.list.find((c) => c.code === this.country) ?? null;
        },
        filtered() {
            const q = this.query.trim().toLowerCase().replace(/^\+/, '');
            return q === '' ? this.list : this.list.filter((c) => c.name.toLowerCase().includes(q) || c.dial.startsWith(q) || c.code.toLowerCase() === q);
        },
        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.query = '';
                this.active = Math.max(0, this.list.findIndex((c) => c.code === this.country));
                this.$nextTick(() => {
                    this.$refs.search?.focus();
                    this.$refs.list?.querySelector('[aria-selected=true]')?.scrollIntoView({ block: 'center' });
                });
            }
        },
        close() {
            this.open = false;
        },
        choose(code) {
            this.country = code;
            this.open = false;
            this.sync();
            this.$refs.input?.focus();
        },
        // Eingabe säubern und als E.164 melden; beginnt sie mit +, passt sich das Land an
        sync() {
            const text = this.number.trim();
            if (text.startsWith('+')) {
                const found = splitE164(toE164(text, this.country), this.list.map((c) => c.code));
                if (found) {
                    this.country = found.country;
                }
            }
            publish(this.$refs.hidden, toE164(text, this.country));
        },
        // Tastatur wie beim Select Menu (Audit C2-46): Pfeile laufen an den Enden um, Home/Ende springen an den Rand
        // (steht schon Text im Suchfeld, nur mit Strg, sonst bewegen sie dort den Cursor), Tab schließt die Liste.
        onKey(event) {
            const items = this.filtered();
            const all = items.map((_, index) => index);
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                this.active = Math.max(0, moveActive(items, all, this.active, event.key === 'ArrowDown' ? 1 : -1));
            } else if ((event.key === 'Home' || event.key === 'End') && (event.target !== this.$refs.search || event.ctrlKey || this.query === '')) {
                event.preventDefault();
                this.active = Math.max(0, edgeActive(items, all, event.key === 'End'));
            } else if (event.key === 'Tab') {
                this.open = false;
                return;
            } else if (event.key === 'Enter') {
                event.preventDefault();
                if (items[this.active]) {
                    this.choose(items[this.active].code);
                }
            } else if (event.key === 'Escape') {
                event.stopPropagation();
                this.open = false;
                this.$refs.trigger?.focus();
            }
            this.$nextTick(() => this.$refs.list?.querySelector('[data-active="true"]')?.scrollIntoView({ block: 'nearest' }));
        },
    };
}
