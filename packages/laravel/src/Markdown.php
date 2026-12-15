<?php

namespace Milled;

use Illuminate\Support\Facades\Blade;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;

/**
 * Milled - Markdown
 *
 * Was: Wandelt Markdown-Text (typisch eine KI-Antwort) in sicheres HTML für <milled:markdown>.
 * Warum: Antworten einer KI sind nicht vertrauenswürdig. Deshalb wird HTML im Text entfernt (html_input = strip), Links mit
 *        gefährlichem Ziel (javascript: usw.) werden entschärft, und externe Links öffnen mit noopener in einem neuen Tab.
 *        Es kommt nur league/commonmark zum Einsatz, das Laravel ohnehin mitbringt (GitHub-Variante: Tabellen, Durchgestrichen,
 *        Aufgabenlisten, automatische Links). Codeblöcke werden zu <milled:code-block> mit der Sprache als Titel.
 *        Beim Streaming (Text noch unvollständig) werden offene Codeblöcke, Inline-Code und Fettdruck geschlossen und ein Cursor
 *        angehängt, damit die Darstellung nicht flackert.
 */
class Markdown
{
    /**
     * @param  bool  $streaming  Antwort ist noch unvollständig: Offenes reparieren und einen Cursor anhängen
     * @param  bool  $newTab  externe Links in einem neuen Tab öffnen
     */
    public static function toHtml(string $text, bool $streaming = false, bool $newTab = true): string
    {
        $text = str_replace("\r\n", "\n", $text);

        if ($streaming) {
            $text = self::repair($text);
        }

        $html = trim(self::converter($newTab)->convert($text)->getContent());
        $html = self::codeBlocks($html);
        $html = preg_replace('~<table>.*?</table>~s', '<div class="milled-markdown__table">$0</div>', $html) ?? $html;

        return $streaming ? self::withCaret($html) : $html;
    }

    /**
     * Entfernt die gemeinsame Einrückung eines Textes, der in einem Slot steht (sonst wäre er ein Codeblock).
     * Blade schneidet die Einrückung der ersten Zeile selbst ab; deshalb zählen für das Maß die Folgezeilen, und nur ein
     * einzeiliger Text wird nach seiner eigenen Einrückung bemessen.
     */
    public static function dedent(string $text): string
    {
        $lines = explode("\n", str_replace("\r\n", "\n", $text));
        $indents = [];
        foreach (array_slice($lines, 1) as $line) {
            if (trim($line) !== '') {
                $indents[] = strlen($line) - strlen(ltrim($line, ' '));
            }
        }
        $cut = $indents === [] ? 0 : min($indents);

        return trim(implode("\n", array_map(fn (string $line) => substr($line, min($cut, strlen($line) - strlen(ltrim($line, ' ')))), $lines)));
    }

    /**
     * Schließt, was bei einem halb angekommenen Text offen ist: Codeblock, Inline-Code, Fettdruck.
     */
    public static function repair(string $text): string
    {
        $open = false;
        foreach (explode("\n", $text) as $line) {
            if (preg_match('/^\s{0,3}(```|~~~)/', $line)) {
                $open = ! $open;
            }
        }
        if ($open) {
            return rtrim($text)."\n```";
        }

        $outside = preg_replace('/```.*?```/s', '', $text) ?? $text;
        if (substr_count($outside, '`') % 2 === 1) {
            $text .= '`';
        }
        if (substr_count($outside, '**') % 2 === 1) {
            $text .= '**';
        }

        return $text;
    }

    protected static function converter(bool $newTab): MarkdownConverter
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        $environment = new Environment([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 25,
            'external_link' => [
                'internal_hosts' => $host ? [$host] : [],
                'open_in_new_window' => $newTab,
                'html_class' => 'milled-markdown__external',
                'nofollow' => 'external',
                'noopener' => 'external',
                'noreferrer' => 'external',
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new GithubFlavoredMarkdownExtension);
        $environment->addExtension(new ExternalLinkExtension);

        return new MarkdownConverter($environment);
    }

    /**
     * Ersetzt <pre><code> durch den Milled-Code-Block (mit Sprache als Titel, Kopieren-Knopf).
     */
    protected static function codeBlocks(string $html): string
    {
        return preg_replace_callback('~<pre><code(?: class="language-([\w+#.-]+)")?>(.*?)</code></pre>~s', function (array $match): string {
            $language = $match[1] !== '' ? $match[1] : null;

            return trim(Blade::render('<milled:code-block :code="$code" :language="$language ?? \'text\'" :title="$language" size="sm" />', [
                'code' => html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5),
                'language' => $language,
            ]));
        }, $html) ?? $html;
    }

    /**
     * Hängt den blinkenden Cursor ans Ende des letzten Absatzes, Listenpunkts oder Titels (sonst ans Ende).
     */
    protected static function withCaret(string $html): string
    {
        $caret = '<span class="milled-markdown__caret" aria-hidden="true"></span>';
        $inside = preg_replace('~(</(?:p|li|h[1-6]|td)>)((?:\s*</(?:ul|ol|tr|tbody|table|blockquote|div)>)*)\s*$~', $caret.'$1$2', $html, 1, $count);

        return $count > 0 && $inside !== null ? $inside : $html.$caret;
    }
}
