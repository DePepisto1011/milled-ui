/**
 * Milled – editor (Alpine-Komponente)
 */
import { boundValue } from '../lib/forms.js';
import { bindHidden, publish } from '../lib/publish.js';
import { t } from '../lib/i18n.js';
import { htmlToMarkdown, markdownToHtml } from '../lib/markdown.js';

/**
 * Ziel eines Tastendrucks in einer Werkzeugleiste (Muster "Toolbar"): Pfeil links/rechts mit Umlauf, Pos1/Ende an den Rand.
 *
 * @returns {number|null} Nummer des nächsten Knopfes oder null, wenn die Taste die Leiste nicht betrifft
 */
export function toolbarIndex(key, index, length) {
    if (length === 0) {
        return null;
    }
    switch (key) {
        case 'ArrowRight':
            return (index + 1) % length;
        case 'ArrowLeft':
            return (index - 1 + length) % length;
        case 'Home':
            return 0;
        case 'End':
            return length - 1;
        default:
            return null;
    }
}

/**
 * Rich-Text-Editor auf Basis von contenteditable.
 * Der Text wird als Markdown (Standard) oder als HTML in das versteckte Feld geschrieben. Im Markdown-Modus gibt es zusätzlich eine Quelltext-Ansicht.
 * Achtung: Der erzeugte Text ist NICHT bereinigt. Vor dem Anzeigen serverseitig bereinigen (<milled:rich-text>).
 */
export function editor({ start = '', format = 'markdown' } = {}) {
    const markdown = format !== 'html';
    const commands = ['bold', 'italic', 'underline', 'strikeThrough', 'insertUnorderedList', 'insertOrderedList', 'justifyLeft', 'justifyCenter', 'justifyRight', 'justifyFull', 'subscript', 'superscript'];

    return {
        value: start,
        source: false,
        active: {},
        init() {
            // Markdown wird für die Bearbeitung in HTML umgewandelt (alles Eingegebene maskiert), HTML kommt bereits bereinigt vom Server
            this.$refs.content.innerHTML = markdown ? markdownToHtml(start) : start;
            this.onSelection = () => this.refreshState();
            document.addEventListener('selectionchange', this.onSelection);
            // wire:model sitzt am versteckten Feld: Startwert und Livewire-Updates (z. B. Leeren nach dem Speichern) übernehmen
            const adopt = () => {
                const next = boundValue(this.$refs.hidden);
                if (next === this.value) {
                    return;
                }
                // Markdown wird beim Umwandeln maskiert. Fremdes HTML ungeprüft einzusetzen wäre unsicher (es kommt nicht durch
                // die Bereinigung des Servers), daher übernimmt der HTML-Modus von außen nur das Leeren.
                if (markdown) {
                    this.$refs.content.innerHTML = markdownToHtml(next);
                    if (this.$refs.source) {
                        this.$refs.source.value = next;
                    }
                } else if (next === '') {
                    this.$refs.content.innerHTML = '';
                } else {
                    return;
                }
                this.value = next;
            };
            this.stopHidden = bindHidden(this.$root, this.$refs.hidden, () => {
                adopt();
                this.$nextTick(adopt);
            });
        },
        destroy() {
            this.stopHidden?.();
            document.removeEventListener('selectionchange', this.onSelection);
        },
        // ----- Werkzeugleiste mit Roving-Tabindex (Audit C2-56): ein Tab-Stopp, Pfeile wandern -----
        /** Bedienbare Knöpfe der Leiste (ohne Einträge des Absatz-Menüs, ohne gesperrte) */
        toolbarButtons() {
            const toolbar = this.$refs.toolbar;
            return toolbar ? [...toolbar.querySelectorAll('.milled-editor__btn')].filter((button) => !button.disabled) : [];
        },
        /** Den Knopf zum einzigen Tab-Stopp machen; gesperrte Knöpfe geben den Tab-Stopp an den ersten bedienbaren ab */
        rove(target) {
            const buttons = this.toolbarButtons();
            const current = buttons.includes(target) ? target : (buttons.find((button) => button.tabIndex === 0) ?? buttons[0]);
            this.$refs.toolbar?.querySelectorAll('.milled-editor__btn').forEach((button) => (button.tabIndex = button === current ? 0 : -1));
        },
        onToolbarKey(event) {
            const buttons = this.toolbarButtons();
            const index = buttons.indexOf(event.target);
            const next = toolbarIndex(event.key, index, buttons.length);
            if (index === -1 || next === null) {
                return;
            }
            event.preventDefault();
            this.rove(buttons[next]);
            buttons[next].focus();
        },
        refreshState() {
            if (!this.$refs.content?.contains(document.getSelection()?.anchorNode ?? null)) {
                return;
            }
            const state = {};
            commands.forEach((command) => (state[command] = document.queryCommandState(command)));
            state.block = String(document.queryCommandValue('formatBlock') || '').toLowerCase().replace(/[<>]/g, '');
            state.code = this.inside('code');
            state.mark = this.inside('mark');
            this.active = state;
        },
        // Liegt die Auswahl in einem Element dieser Art (innerhalb der Bearbeitungsansicht)?
        inside(tag) {
            const node = document.getSelection()?.anchorNode ?? null;
            const element = node?.nodeType === 3 ? node.parentElement : node;
            const found = element?.closest?.(tag) ?? null;

            return !!found && this.$refs.content.contains(found);
        },
        // Wert der Absatzformat-Auswahl: Absatz oder Überschrift 1 bis 3 (alles andere zählt als Absatz)
        blockValue() {
            return /^h[1-3]$/.test(this.active.block ?? '') ? this.active.block : 'p';
        },
        setBlock(value) {
            if (this.source) {
                return;
            }
            this.$refs.content.focus();
            document.execCommand('formatBlock', false, value === 'p' ? 'p' : value);
            this.sync();
        },
        // Auswahl in ein Element wickeln oder daraus befreien (Code, Markierung)
        mark(tag) {
            if (this.source) {
                return;
            }
            const content = this.$refs.content;
            content.focus();
            const selection = document.getSelection();
            if (!selection?.rangeCount) {
                return;
            }
            const existing = this.inside(tag) ? (selection.anchorNode.nodeType === 3 ? selection.anchorNode.parentElement : selection.anchorNode).closest(tag) : null;
            if (existing) {
                existing.replaceWith(...existing.childNodes);
            } else if (!selection.isCollapsed) {
                const range = selection.getRangeAt(0);
                const wrapper = document.createElement(tag);
                wrapper.appendChild(range.extractContents());
                range.insertNode(wrapper);
                selection.removeAllRanges();
                const after = document.createRange();
                after.selectNodeContents(wrapper);
                selection.addRange(after);
            }
            this.sync();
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
                // Gesperrte Knöpfe verlieren den Tab-Stopp an den Markdown-Schalter
                this.$nextTick(() => {
                    this.rove(null);
                    this.$refs.source.focus();
                });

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
