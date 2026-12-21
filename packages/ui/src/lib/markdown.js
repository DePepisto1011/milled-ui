/**
 * Milled – Markdown für den Editor (ohne Abhängigkeiten)
 *
 * Zwei kleine Umwandler für den Editor: htmlToMarkdown liest den bearbeiteten Text (DOM) und schreibt Markdown, markdownToHtml macht aus Markdown
 * wieder HTML für die Bearbeitung. Sie decken den Umfang des Editors ab (Absätze, Überschriften, Fett, Kursiv, Durchgestrichen, Code, Links, Listen,
 * Zitate, Trennlinie). Die Ausgabe für Besucher erzeugt der Server (Milled\Markdown, <milled:rich-text>); dies hier ist nur die Bearbeitungsansicht.
 * Markdown-Text wird nie als HTML durchgereicht: alles Eingegebene wird maskiert, Links nur mit harmlosem Ziel.
 */

const SAFE_URL = /^(https?:\/\/|mailto:|tel:|\/|#)/i;

/** @param {string} value */
export function escapeHtml(value) {
    return String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

/** Ist das Ziel eines Links harmlos (kein javascript: o. Ä.)? */
export function isSafeUrl(url) {
    return SAFE_URL.test(String(url).trim());
}

/* ---------------------------------------------------------------------------------------------------------------------------------
   Markdown -> HTML
   --------------------------------------------------------------------------------------------------------------------------------- */

/** Inline-Auszeichnung: Code, Fett, Kursiv, Durchgestrichen, Links, harte Zeilenumbrüche. Eingabe ist roher Text, Ausgabe sicheres HTML. */
export function inlineToHtml(text) {
    const codes = [];
    let out = String(text).replace(/`([^`\n]+)`/g, (_, code) => {
        codes.push(`<code>${escapeHtml(code)}</code>`);

        return `\u0000${codes.length - 1}\u0000`;
    });

    // Maskierte Zeichen (\*) vor dem Auswerten merken
    const escaped = [];
    out = out.replace(/\\([\\`*_{}\[\]()#+\-.!>~|])/g, (_, char) => {
        escaped.push(escapeHtml(char));

        return `\u0001${escaped.length - 1}\u0001`;
    });

    out = escapeHtml(out);
    out = out.replace(/\[([^\]]+)\]\(((?:[^()\s]|\([^()\s]*\))+)(?:\s+&quot;[^&]*&quot;)?\)/g, (match, label, url) => {
        const target = url.replace(/&amp;/g, '&');

        return isSafeUrl(target) ? `<a href="${escapeHtml(target)}">${label}</a>` : label;
    });
    out = out
        .replace(/\*\*([^*\n]+)\*\*|__([^_\n]+)__/g, (_, a, b) => `<strong>${a ?? b}</strong>`)
        .replace(/(^|[^*\w])\*([^*\n]+)\*(?!\*)|(^|[^_\w])_([^_\n]+)_(?!_)/g, (_, p1, a, p2, b) => `${p1 ?? p2}<em>${a ?? b}</em>`)
        .replace(/~~([^~\n]+)~~/g, '<s>$1</s>')
        .replace(/ {2,}\n|\\\n/g, '<br>');

    return out.replace(/\u0001(\d+)\u0001/g, (_, i) => escaped[Number(i)]).replace(/\u0000(\d+)\u0000/g, (_, i) => codes[Number(i)]);
}

/** @returns {{ type: string, text?: string, level?: number, ordered?: boolean, items?: any[], lines?: string[], lang?: string }[]} */
function parseBlocks(lines) {
    const blocks = [];
    let i = 0;

    const indentOf = (line) => line.length - line.trimStart().length;
    const isBlank = (line) => line.trim() === '';

    while (i < lines.length) {
        const line = lines[i];

        if (isBlank(line)) {
            i++;
            continue;
        }

        const fence = line.match(/^\s{0,3}(```|~~~)\s*([\w+-]*)\s*$/);
        if (fence) {
            const code = [];
            i++;
            while (i < lines.length && !lines[i].trim().startsWith(fence[1])) {
                code.push(lines[i]);
                i++;
            }
            i++;
            blocks.push({ type: 'code', text: code.join('\n'), lang: fence[2] });
            continue;
        }

        const heading = line.match(/^\s{0,3}(#{1,6})\s+(.*?)\s*#*\s*$/);
        if (heading) {
            blocks.push({ type: 'heading', level: heading[1].length, text: heading[2] });
            i++;
            continue;
        }

        if (/^\s{0,3}([-*_])(\s*\1){2,}\s*$/.test(line)) {
            blocks.push({ type: 'hr' });
            i++;
            continue;
        }

        if (/^\s{0,3}>/.test(line)) {
            const quote = [];
            while (i < lines.length && /^\s{0,3}>/.test(lines[i])) {
                quote.push(lines[i].replace(/^\s{0,3}> ?/, ''));
                i++;
            }
            blocks.push({ type: 'quote', lines: quote });
            continue;
        }

        const list = line.match(/^(\s*)([-*+]|\d+[.)])\s+/);
        if (list) {
            const base = list[1].length;
            const ordered = /\d/.test(list[2]);
            const raw = [];
            while (i < lines.length && (/^(\s*)([-*+]|\d+[.)])\s+/.test(lines[i]) || (!isBlank(lines[i]) && indentOf(lines[i]) > base))) {
                if (/^(\s*)([-*+]|\d+[.)])\s+/.test(lines[i]) && indentOf(lines[i]) < base) {
                    break;
                }
                raw.push(lines[i]);
                i++;
            }
            const items = [];
            raw.forEach((entry) => {
                const marker = entry.match(/^(\s*)([-*+]|\d+[.)])\s+(.*)$/);
                if (marker && marker[1].length === base) {
                    items.push({ text: marker[3], children: [] });
                } else if (items.length) {
                    items[items.length - 1].children.push(entry);
                }
            });
            blocks.push({ type: 'list', ordered, items });
            continue;
        }

        const paragraph = [];
        while (i < lines.length && !isBlank(lines[i]) && !/^\s{0,3}(#{1,6}\s|>|```|~~~)/.test(lines[i]) && !/^\s{0,3}([-*_])(\s*\1){2,}\s*$/.test(lines[i]) && !(paragraph.length && /^(\s*)([-*+]|\d+[.)])\s+/.test(lines[i]))) {
            paragraph.push(lines[i].replace(/\s+$/, (spaces) => (spaces.length >= 2 ? '  ' : '')));
            i++;
        }
        blocks.push({ type: 'paragraph', text: paragraph.join('\n') });
    }

    return blocks;
}

function renderBlocks(blocks) {
    return blocks
        .map((block) => {
            switch (block.type) {
                case 'heading':
                    return `<h${block.level}>${inlineToHtml(block.text)}</h${block.level}>`;
                case 'hr':
                    return '<hr>';
                case 'code':
                    return `<pre><code${block.lang ? ` class="language-${escapeHtml(block.lang)}"` : ''}>${escapeHtml(block.text)}</code></pre>`;
                case 'quote':
                    return `<blockquote>${renderBlocks(parseBlocks(block.lines))}</blockquote>`;
                case 'list': {
                    const tag = block.ordered ? 'ol' : 'ul';
                    const items = block.items
                        .map((item) => {
                            const nested = item.children.length ? renderBlocks(parseBlocks(dedent(item.children))) : '';

                            return `<li>${inlineToHtml(item.text)}${nested}</li>`;
                        })
                        .join('');

                    return `<${tag}>${items}</${tag}>`;
                }
                default:
                    return `<p>${inlineToHtml(block.text.replace(/( {2,}|\\)\n/g, '$1\u0002').replace(/\n/g, ' ').replace(/\u0002/g, '\n'))}</p>`;
            }
        })
        .join('');
}

function dedent(lines) {
    const indents = lines.filter((line) => line.trim() !== '').map((line) => line.length - line.trimStart().length);
    const cut = indents.length ? Math.min(...indents) : 0;

    return lines.map((line) => line.slice(cut));
}

/**
 * Markdown als sicheres HTML für die Bearbeitungsansicht.
 *
 * @param {string} markdown
 * @returns {string}
 */
export function markdownToHtml(markdown) {
    return renderBlocks(parseBlocks(String(markdown ?? '').replace(/\r\n?/g, '\n').split('\n')));
}

/* ---------------------------------------------------------------------------------------------------------------------------------
   HTML (DOM) -> Markdown
   --------------------------------------------------------------------------------------------------------------------------------- */

const BLOCK_TAGS = new Set(['P', 'DIV', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'UL', 'OL', 'LI', 'BLOCKQUOTE', 'PRE', 'HR', 'TABLE']);

function escapeText(text) {
    return text.replace(/\\/g, '\\\\').replace(/([`*_\[\]])/g, '\\$1').replace(/~~/g, '\\~\\~');
}

function inlineMarkdown(node) {
    return Array.from(node.childNodes ?? [])
        .map((child) => {
            if (child.nodeType === 3) {
                return escapeText(String(child.textContent).replace(/\s+/g, ' '));
            }
            if (child.nodeType !== 1) {
                return '';
            }
            const tag = String(child.nodeName).toUpperCase();
            const inner = inlineMarkdown(child);
            const wrap = (mark) => (inner.trim() === '' ? inner : `${inner.match(/^\s*/)[0]}${mark}${inner.trim()}${mark}${inner.match(/\s*$/)[0]}`);

            switch (tag) {
                case 'B':
                case 'STRONG':
                    return wrap('**');
                case 'I':
                case 'EM':
                    return wrap('*');
                case 'S':
                case 'STRIKE':
                case 'DEL':
                    return wrap('~~');
                case 'CODE':
                    return `\`${String(child.textContent).replace(/`/g, '')}\``;
                case 'BR':
                    return '  \n';
                case 'A': {
                    const href = child.getAttribute?.('href') ?? '';

                    return href && isSafeUrl(href) ? `[${inner}](${href.replace(/\)/g, '%29').replace(/ /g, '%20')})` : inner;
                }
                default:
                    return BLOCK_TAGS.has(tag) ? inner : inner;
            }
        })
        .join('');
}

function blockMarkdown(node) {
    const blocks = [];
    let run = '';
    const flush = () => {
        if (run.trim() !== '') {
            blocks.push(run.replace(/^\s+|\s+$/g, '').replace(/\n +/g, '\n'));
        }
        run = '';
    };

    for (const child of Array.from(node.childNodes ?? [])) {
        if (child.nodeType === 3) {
            run += escapeText(String(child.textContent).replace(/\s+/g, ' '));
            continue;
        }
        if (child.nodeType !== 1) {
            continue;
        }
        const tag = String(child.nodeName).toUpperCase();

        if (!BLOCK_TAGS.has(tag)) {
            run += inlineMarkdown({ childNodes: [child] });
            continue;
        }

        flush();

        if (/^H[1-6]$/.test(tag)) {
            blocks.push(`${'#'.repeat(Number(tag[1]))} ${inlineMarkdown(child).trim()}`);
        } else if (tag === 'HR') {
            blocks.push('---');
        } else if (tag === 'PRE') {
            blocks.push(`\`\`\`\n${String(child.textContent).replace(/\n$/, '')}\n\`\`\``);
        } else if (tag === 'BLOCKQUOTE') {
            const inner = blockMarkdown(child);
            blocks.push(inner.split('\n').map((line) => (line === '' ? '>' : `> ${line}`)).join('\n'));
        } else if (tag === 'UL' || tag === 'OL') {
            blocks.push(listMarkdown(child, tag === 'OL'));
        } else if (tag === 'LI') {
            blocks.push(`- ${blockMarkdown(child)}`);
        } else if (tag === 'TABLE') {
            blocks.push(inlineMarkdown(child).trim());
        } else {
            const hasBlocks = Array.from(child.childNodes ?? []).some((c) => c.nodeType === 1 && BLOCK_TAGS.has(String(c.nodeName).toUpperCase()));
            const text = hasBlocks ? blockMarkdown(child) : inlineMarkdown(child).replace(/^\s+|\s+$/g, '');
            if (text !== '') {
                blocks.push(text);
            }
        }
    }
    flush();

    return blocks.join('\n\n');
}

function listMarkdown(list, ordered) {
    return Array.from(list.childNodes ?? [])
        .filter((item) => item.nodeType === 1 && String(item.nodeName).toUpperCase() === 'LI')
        .map((item, index) => {
            const marker = ordered ? `${index + 1}. ` : '- ';
            const pad = ' '.repeat(marker.length);
            const own = [];
            const nested = [];
            for (const child of Array.from(item.childNodes ?? [])) {
                const tag = child.nodeType === 1 ? String(child.nodeName).toUpperCase() : '';
                if (tag === 'UL' || tag === 'OL') {
                    nested.push(listMarkdown(child, tag === 'OL'));
                } else {
                    own.push(child);
                }
            }
            const text = inlineMarkdown({ childNodes: own }).replace(/^\s+|\s+$/g, '').replace(/\n/g, `\n${pad}`);
            const nestedText = nested.map((block) => block.split('\n').map((line) => pad + line).join('\n')).join('\n');

            return `${marker}${text}${nestedText ? `\n${nestedText}` : ''}`;
        })
        .join('\n');
}

/**
 * Der bearbeitete Text (DOM) als Markdown. Was Markdown nicht kennt (Unterstrichen, Ausrichtung, Farben), entfällt.
 *
 * @param {{ childNodes: ArrayLike<any> }} root
 * @returns {string}
 */
export function htmlToMarkdown(root) {
    return blockMarkdown(root).trim();
}
