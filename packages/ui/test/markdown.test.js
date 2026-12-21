import test from 'node:test';
import assert from 'node:assert/strict';
import { markdownToHtml, htmlToMarkdown, inlineToHtml, isSafeUrl } from '../src/lib/markdown.js';

// Minimales DOM für den Test (Knoten mit nodeType, nodeName, childNodes, getAttribute, textContent)
const text = (value) => ({ nodeType: 3, nodeName: '#text', textContent: value, childNodes: [] });
const el = (tag, attrs = {}, ...children) => {
    const kids = children.map((child) => (typeof child === 'string' ? text(child) : child));

    return {
        nodeType: 1,
        nodeName: tag.toUpperCase(),
        childNodes: kids,
        getAttribute: (name) => attrs[name] ?? null,
        get textContent() {
            return kids.map((kid) => kid.textContent).join('');
        },
    };
};
const root = (...children) => el('div', {}, ...children);

test('Markdown -> HTML: Überschriften, Absätze, Hervorhebungen und Code', () => {
    assert.equal(markdownToHtml('# Titel\n\nText mit **fett**, *kursiv*, ~~weg~~ und `code`.'), '<h1>Titel</h1><p>Text mit <strong>fett</strong>, <em>kursiv</em>, <s>weg</s> und <code>code</code>.</p>');
    assert.equal(markdownToHtml('zwei\nZeilen'), '<p>zwei Zeilen</p>');
    assert.equal(markdownToHtml('hart  \numbrochen'), '<p>hart<br>umbrochen</p>');
});

test('Markdown -> HTML: Listen (auch verschachtelt), Zitat, Trennlinie, Codeblock', () => {
    assert.equal(markdownToHtml('- a\n- b'), '<ul><li>a</li><li>b</li></ul>');
    assert.equal(markdownToHtml('1. eins\n2. zwei'), '<ol><li>eins</li><li>zwei</li></ol>');
    assert.equal(markdownToHtml('- a\n  - a1\n  - a2\n- b'), '<ul><li>a<ul><li>a1</li><li>a2</li></ul></li><li>b</li></ul>');
    assert.equal(markdownToHtml('> Zitat\n> weiter'), '<blockquote><p>Zitat weiter</p></blockquote>');
    assert.equal(markdownToHtml('---'), '<hr>');
    assert.equal(markdownToHtml('```php\necho 1 < 2;\n```'), '<pre><code class="language-php">echo 1 &lt; 2;</code></pre>');
});

test('Markdown -> HTML: HTML im Text wird maskiert, unsichere Links entfallen', () => {
    assert.equal(markdownToHtml('<script>alert(1)</script>'), '<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>');
    assert.equal(markdownToHtml('[x](javascript:alert(1))'), '<p>x</p>');
    assert.equal(markdownToHtml('[Milled](https://example.com/a?b=1&c=2)'), '<p><a href="https://example.com/a?b=1&amp;c=2">Milled</a></p>');
    assert.equal(inlineToHtml('\\*kein fett\\*'), '*kein fett*');
    assert.equal(isSafeUrl('mailto:a@b.de'), true);
    assert.equal(isSafeUrl('data:text/html,x'), false);
});

test('HTML -> Markdown: Absätze, Hervorhebungen, Überschriften, Links', () => {
    const dom = root(
        el('h2', {}, 'Titel'),
        el('p', {}, 'Ein ', el('b', {}, 'fetter'), ' und ', el('i', {}, 'kursiver'), ' Text mit ', el('s', {}, 'Streich'), ' und ', el('a', { href: 'https://example.com' }, 'Link'), '.'),
        el('p', {}, 'Zweiter Absatz'),
    );

    assert.equal(htmlToMarkdown(dom), '## Titel\n\nEin **fetter** und *kursiver* Text mit ~~Streich~~ und [Link](https://example.com).\n\nZweiter Absatz');
});

test('HTML -> Markdown: Listen, Zitat, Zeilenumbruch und Zeilen als div (wie Chrome sie erzeugt)', () => {
    const dom = root(
        el('ul', {}, el('li', {}, 'a', el('ul', {}, el('li', {}, 'a1'))), el('li', {}, 'b')),
        el('ol', {}, el('li', {}, 'eins'), el('li', {}, 'zwei')),
        el('blockquote', {}, 'Zitat'),
        el('div', {}, 'Zeile', el('br'), 'zwei'),
        el('div', {}, 'nächste Zeile'),
    );

    assert.equal(htmlToMarkdown(dom), '- a\n  - a1\n- b\n\n1. eins\n2. zwei\n\n> Zitat\n\nZeile  \nzwei\n\nnächste Zeile');
});

test('HTML -> Markdown: Sonderzeichen werden maskiert, Unterstrichen und Ausrichtung entfallen, unsichere Links bleiben nur Text', () => {
    assert.equal(htmlToMarkdown(root(el('p', {}, '2 * 3 = _sechs_ [x]'))), '2 \\* 3 = \\_sechs\\_ \\[x\\]');
    assert.equal(htmlToMarkdown(root(el('p', {}, el('u', {}, 'unter')))), 'unter');
    assert.equal(htmlToMarkdown(root(el('a', { href: 'javascript:alert(1)' }, 'böse'))), 'böse');
});

test('Markdown -> HTML -> Markdown bleibt für den Umfang des Editors stabil', () => {
    const source = '## Titel\n\nText mit **fett** und *kursiv*.\n\n- a\n- b\n\n> Zitat';
    const html = markdownToHtml(source);
    // aus dem erzeugten HTML ein DOM bauen (vereinfacht über denselben Aufbau)
    const dom = root(
        el('h2', {}, 'Titel'),
        el('p', {}, 'Text mit ', el('strong', {}, 'fett'), ' und ', el('em', {}, 'kursiv'), '.'),
        el('ul', {}, el('li', {}, 'a'), el('li', {}, 'b')),
        el('blockquote', {}, el('p', {}, 'Zitat')),
    );

    assert.equal(html, '<h2>Titel</h2><p>Text mit <strong>fett</strong> und <em>kursiv</em>.</p><ul><li>a</li><li>b</li></ul><blockquote><p>Zitat</p></blockquote>');
    assert.equal(htmlToMarkdown(dom), source);
});
