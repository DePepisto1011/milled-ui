<?php

namespace Milled;

use Illuminate\Support\Facades\Blade;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\StringContainerInterface;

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
 *        Bilder lädt der Text nur mit Freigabe (images): Eine Bild-URL in einer KI-Antwort kann Daten an fremde Server tragen
 *        (Prompt-Injection), und der Browser lüde sie sofort. Ohne Freigabe wird ein Bild deshalb ein Link "Bild: alt", mit Freigabe
 *        ein <img loading="lazy" referrerpolicy="no-referrer">. Statt true geht auch eine Liste erlaubter Hosts.
 */
class Markdown
{
    /**
     * @param  bool  $streaming  Antwort ist noch unvollständig: Offenes reparieren und einen Cursor anhängen
     * @param  bool  $newTab  externe Links in einem neuen Tab öffnen
     * @param  bool|list<string>  $images  Bilder anzeigen: false = als Link (Standard), true = alle, Liste = nur von diesen Hosts
     *                                     (eine relative Adresse zählt als Host der App)
     */
    public static function toHtml(string $text, bool $streaming = false, bool $newTab = true, bool|array $images = false): string
    {
        $text = str_replace("\r\n", "\n", $text);

        if ($streaming) {
            $text = self::repair($text);
        }

        $html = trim(self::converter($newTab, $images)->convert($text)->getContent());
        $html = self::codeBlocks($html);
        // Breite Tabellen scrollen waagerecht: der Bereich ist per Tastatur erreichbar und benannt (Befund C6-55)
        $html = preg_replace('~<table>.*?</table>~s', '<div class="milled-markdown__table" tabindex="0" role="region" aria-label="'.e(__('milled::milled.markdown.table')).'">$0</div>', $html) ?? $html;
        if ($newTab) {
            // Externe Links öffnen in einem neuen Tab: das hört man auch (Befund C6-54); das Zeichen ↗ setzt ai.css
            $html = preg_replace('~(<a\b[^>]*class="milled-markdown__external"[^>]*>)(.*?)</a>~s', '$1$2<span class="milled-sr-only"> '.e(__('milled::milled.common.new_tab')).'</span></a>', $html) ?? $html;
        }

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

    /**
     * @param  bool|list<string>  $images
     */
    protected static function converter(bool $newTab, bool|array $images = false): MarkdownConverter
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
        // Läuft vor der Link-Kennzeichnung (Priorität -50), damit ein zum Link gewordenes Bild wie jeder externe Link behandelt wird
        $environment->addEventListener(DocumentParsedEvent::class, fn (DocumentParsedEvent $event) => self::guardImages($event, $images, $host ?: null));

        return new MarkdownConverter($environment);
    }

    /**
     * Freigegebene Bilder laden träge und ohne Referrer; alle anderen werden ein Link "Bild: alt" auf dieselbe Adresse.
     *
     * @param  bool|list<string>  $images
     */
    protected static function guardImages(DocumentParsedEvent $event, bool|array $images, ?string $appHost): void
    {
        $found = [];
        foreach ($event->getDocument()->iterator() as $node) {
            if ($node instanceof Image) {
                $found[] = $node;
            }
        }

        foreach ($found as $image) {
            if (self::imageAllowed($image->getUrl(), $images, $appHost)) {
                $image->data->set('attributes/loading', 'lazy');
                $image->data->set('attributes/referrerpolicy', 'no-referrer');

                continue;
            }

            $alt = self::altText($image);
            $label = new Text($alt === '' ? __('milled::milled.markdown.image_untitled') : __('milled::milled.markdown.image', ['alt' => $alt]));
            // Steht das Bild schon in einem Link ([![…](bild)](ziel)), bleibt nur der Text: Links lassen sich nicht verschachteln
            if (self::insideLink($image)) {
                $image->replaceWith($label);

                continue;
            }
            $link = new Link($image->getUrl(), null, $image->getTitle());
            $link->appendChild($label);
            $image->replaceWith($link);
        }
    }

    /**
     * @param  bool|list<string>  $images
     */
    protected static function imageAllowed(string $url, bool|array $images, ?string $appHost): bool
    {
        if (is_bool($images)) {
            return $images;
        }

        $host = parse_url($url, PHP_URL_HOST) ?: $appHost;
        $allowed = array_map(fn ($entry) => strtolower(trim((string) $entry)), $images);

        return $host !== null && in_array(strtolower($host), $allowed, true);
    }

    protected static function insideLink(Image $image): bool
    {
        for ($parent = $image->parent(); $parent !== null; $parent = $parent->parent()) {
            if ($parent instanceof Link) {
                return true;
            }
        }

        return false;
    }

    /** Alternativtext eines Bildes: der reine Text seiner Kinder (Hervorhebungen und Code eingeschlossen). */
    protected static function altText(Image $image): string
    {
        $text = '';
        foreach ($image->iterator() as $node) {
            if ($node instanceof StringContainerInterface && $node !== $image) {
                $text .= $node->getLiteral();
            }
        }

        return trim($text);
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
