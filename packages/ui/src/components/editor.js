/**
 * Milled – editor (Alpine-Komponente)
 */
import { publish } from '../lib/publish.js';
import { t } from '../lib/i18n.js';
import { htmlToMarkdown, markdownToHtml } from '../lib/markdown.js';

/**
 * Rich-Text-Editor auf Basis von contenteditable.
 * Der Text wird als Markdown (Standard) oder als HTML in das versteckte Feld geschrieben. Im Markdown-Modus gibt es zusätzlich eine Quelltext-Ansicht.
 * Achtung: Der erzeugte Text ist NICHT bereinigt. Vor dem Anzeigen serverseitig bereinigen (<milled:rich-text>).
 */
export function editor({ start = '', format = 'markdown' } = {}) {
    const markdown = format !== 'html';
    const commands = ['bold', 'italic', 'underline', 'strikeThrough', 'insertUnorderedList', 'insertOrderedList', 'justifyLeft', 'justifyCenter', 'justifyRight', 'justifyFull'];

    return {
        value: start,
        source: false,
        active: {},
        init() {
            // Markdown wird für die Bearbeitung in HTML umgewandelt (alles Eingegebene maskiert), HTML kommt bereits bereinigt vom Server
            this.$refs.content.innerHTML = markdown ? markdownToHtml(start) : start;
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
        run(command, argument = null) {
            if (this.source) {
                return;
            }
            this.$refs.content.focus();
            document.execCommand(command, false, argument);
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
        // Text im gewählten Format aus der Bearbeitungsansicht lesen
        read() {
            return markdown ? htmlToMarkdown(this.$refs.content) : this.$refs.content.innerHTML;
        },
        sync() {
            this.value = this.read();
            publish(this.$refs.hidden, this.value);
            this.refreshState();
        },
        // Quelltext-Ansicht (nur Markdown): Umschalten zwischen Bearbeitungsansicht und Markdown-Text
        toggleSource() {
            if (!markdown) {
                return;
            }
            if (!this.source) {
                this.$refs.source.value = this.read();
                this.source = true;
                this.$nextTick(() => this.$refs.source.focus());

                return;
            }
            this.$refs.content.innerHTML = markdownToHtml(this.$refs.source.value);
            this.source = false;
            this.sync();
            this.$nextTick(() => this.$refs.content.focus());
        },
        syncSource() {
            this.value = this.$refs.source.value;
            publish(this.$refs.hidden, this.value);
        },
        onPaste(event) {
            // Eingefügter Text wird als reiner Text übernommen (kein fremdes Layout, keine Skripte).
            event.preventDefault();
            const text = event.clipboardData?.getData('text/plain') ?? '';
            document.execCommand('insertText', false, text);
        },
    };
}
