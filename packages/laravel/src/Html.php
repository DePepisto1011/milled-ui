<?php

namespace Milled;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Milled - Html
 *
 * Was: Macht gespeichertes HTML (etwa aus dem Editor im HTML-Modus) sicher zur Ausgabe, ohne zusätzliche Abhängigkeit.
 * Warum: HTML aus der Datenbank ist nur so vertrauenswürdig wie die Eingabe. Darum gilt eine Positivliste: Erlaubt sind Absätze, Überschriften, Fett,
 *        Kursiv, Unterstrichen, Durchgestrichen, Hoch- und Tiefgestelltes, Markiertes, Listen, Zitat, Code, Trennlinie und Links; alles andere wird entfernt (Skripte, Formulare, Rahmen, Bilder
 *        samt Inhalt, unbekannte Tags nur als Hülle). Von allen Attributen bleiben nur der Link-Verweis (mit harmlosem Ziel) und die Textausrichtung.
 *        Wer lieber Markdown speichert, braucht das nicht: Milled\Markdown entfernt HTML im Text schon beim Umwandeln.
 */
class Html
{
    /** Erlaubte Tags */
    private const ALLOWED = [
        'p', 'br', 'hr', 'div', 'span', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'del', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li', 'blockquote', 'a', 'code', 'pre', 'sub', 'sup', 'mark',
    ];

    /** Tags, die samt Inhalt entfernt werden */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'form', 'input', 'button', 'select', 'textarea', 'link', 'meta', 'base', 'title', 'head'];

    /** Tags, an denen die Textausrichtung erhalten bleibt */
    private const ALIGNABLE = ['p', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'li', 'blockquote'];

    /**
     * @param  bool  $newTab  externe Links in einem neuen Tab öffnen (mit noopener)
     */
    public static function sanitize(string $html, bool $newTab = true): string
    {
        if (trim($html) === '') {
            return '';
        }

        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument('1.0', 'UTF-8');
        $document->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>', LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $document->getElementsByTagName('body')->item(0);

        if (! $body instanceof DOMElement) {
            return '';
        }

        self::clean($body, $newTab);

        $result = '';

        foreach ($body->childNodes as $child) {
            $result .= $document->saveHTML($child);
        }

        return trim($result);
    }

    private static function clean(DOMNode $parent, bool $newTab): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node->nodeType === XML_COMMENT_NODE || $node->nodeType === XML_PI_NODE || $node->nodeType === XML_CDATA_SECTION_NODE) {
                $parent->removeChild($node);

                continue;
            }

            if (! $node instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($node->tagName);

            if (in_array($tag, self::DROP, true)) {
                $parent->removeChild($node);

                continue;
            }

            self::clean($node, $newTab);

            if (! in_array($tag, self::ALLOWED, true)) {
                // Unbekannter Tag: nur die Hülle entfernen, der saubere Inhalt bleibt
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);

                continue;
            }

            self::attributes($node, $tag, $newTab);
        }
    }

    private static function attributes(DOMElement $node, string $tag, bool $newTab): void
    {
        $href = $tag === 'a' ? trim($node->getAttribute('href')) : '';
        $align = null;

        if (in_array($tag, self::ALIGNABLE, true) && preg_match('/text-align\s*:\s*(left|center|right|justify)\b/i', $node->getAttribute('style'), $match)) {
            $align = strtolower($match[1]);
        }

        foreach (iterator_to_array($node->attributes) as $attribute) {
            $node->removeAttribute($attribute->name);
        }

        if ($align !== null) {
            $node->setAttribute('style', 'text-align: '.$align);
        }

        if ($tag === 'a' && $href !== '' && preg_match('~^(https?://|mailto:|tel:|/|#)~i', $href)) {
            $node->setAttribute('href', $href);

            if ($newTab && preg_match('~^https?://~i', $href)) {
                $node->setAttribute('target', '_blank');
                $node->setAttribute('rel', 'noopener noreferrer');
            }
        }
    }
}
