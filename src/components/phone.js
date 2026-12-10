/**
 * Milled – phone (Alpine-Komponente)
 */
import { countryList, formatNational, splitE164, toE164 } from '../lib/phone.js';
import { publish } from '../lib/publish.js';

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
        onKey(event) {
            const items = this.filtered();
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                this.active = Math.min(items.length - 1, this.active + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                this.active = Math.max(0, this.active - 1);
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
