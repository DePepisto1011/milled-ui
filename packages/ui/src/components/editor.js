/**
 * Milled – editor (Alpine-Komponente)
 */
import { publish } from '../lib/publish.js';
import { t } from '../lib/i18n.js';

/**
 * Rich-Text-Editor auf Basis von contenteditable.
 * Achtung: Der erzeugte HTML-Text ist NICHT bereinigt. Vor dem Speichern/Anzeigen serverseitig säubern.
 */
export function editor({ html = '' } = {}) {
    const commands = ['bold', 'italic', 'underline', 'strikeThrough', 'insertUnorderedList', 'insertOrderedList', 'justifyLeft', 'justifyCenter', 'justifyRight', 'justifyFull'];
    return {
        html,
        active: {},
        init() {
            this.$refs.content.innerHTML = this.html;
            document.addEventListener('selectionchange', () => this.refreshState());
        },
        refreshState() {
            if (!this.$refs.content?.contains(document.getSelection()?.anchorNode ?? null)) {
                return;
            }
            const state = {};
            commands.forEach((command) => (state[command] = document.queryCommandState(command)));
            state.block = String(document.queryCommandValue('formatBlock') || '').toLowerCase();
            this.active = state;
        },
        run(command, value = null) {
            this.$refs.content.focus();
            document.execCommand(command, false, value);
            this.sync();
        },
        block(tag) {
            // Zweiter Klick auf dieselbe Überschrift setzt wieder auf normalen Absatz zurück.
            this.run('formatBlock', this.active.block === tag ? 'p' : tag);
        },
        link() {
            const url = window.prompt(t('editor.link_prompt'));
            // Nur harmlose Adressen zulassen (verhindert javascript:-Links).
            if (url && /^(https?:\/\/|mailto:|\/)/i.test(url.trim())) {
                this.run('createLink', url.trim());
            }
        },
        sync() {
            this.html = this.$refs.content.innerHTML;
            publish(this.$refs.hidden, this.html);
            this.refreshState();
        },
        onPaste(event) {
            // Eingefügter Text wird als reiner Text übernommen (kein fremdes Layout, keine Skripte).
            event.preventDefault();
            const text = event.clipboardData?.getData('text/plain') ?? '';
            document.execCommand('insertText', false, text);
        },
    };
}
