<?php

namespace Milled;

use Carbon\Carbon;
use Throwable;

/**
 * Milled - Structured Data (JSON-LD) für <milled:seo-schema>
 *
 * Was: Baut die Daten für Website, Organisation, Artikel, Brotkrumen (BreadcrumbList) und FAQ (FAQPage) und gibt sie als JSON aus.
 * Warum: Pflichtangaben und Adressen werden an einer Stelle geprüft; was fehlt oder ungültig ist, fällt weg, statt ungültige Daten
 *        auszugeben. Das JSON ist für <script type="application/ld+json"> maskiert (kein "</script>" aus Nutzerdaten).
 */
class Schema
{
    /** Erlaubte Artikelarten (schema.org) */
    public const ARTICLE_TYPES = ['Article', 'NewsArticle', 'BlogPosting', 'TechArticle'];

    /**
     * Daten für eine Website (optional mit Suche).
     *
     * @return array<string, mixed>|null
     */
    public static function website(?string $name, ?string $url, ?string $searchUrl = null): ?array
    {
        $url = Seo::absoluteUrl($url);

        if (self::blank($name) || $url === null) {
            return null;
        }

        $data = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => trim((string) $name), 'url' => $url];

        // searchUrl enthält {search_term_string}, z. B. https://example.com/suche?q={search_term_string}
        if ($searchUrl !== null && str_contains($searchUrl, '{search_term_string}') && Seo::absoluteUrl(str_replace('{search_term_string}', 'x', $searchUrl)) !== null) {
            $data['potentialAction'] = [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $searchUrl],
                'query-input' => 'required name=search_term_string',
            ];
        }

        return $data;
    }

    /**
     * Daten für eine Organisation.
     *
     * @param  list<string>  $sameAs  Adressen von Profilen (Mastodon, GitHub, LinkedIn …)
     * @return array<string, mixed>|null
     */
    public static function organization(?string $name, ?string $url, ?string $logo = null, array $sameAs = [], ?string $description = null): ?array
    {
        $url = Seo::absoluteUrl($url);

        if (self::blank($name) || $url === null) {
            return null;
        }

        $data = ['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => trim((string) $name), 'url' => $url];

        if ($logoUrl = Seo::absoluteUrl($logo)) {
            $data['logo'] = $logoUrl;
        }

        if ($text = Seo::description($description)) {
            $data['description'] = $text;
        }

        if ($links = self::urls($sameAs)) {
            $data['sameAs'] = $links;
        }

        return $data;
    }

    /**
     * Daten für einen Artikel. Pflicht ist die Überschrift.
     *
     * @return array<string, mixed>|null
     */
    public static function article(?string $headline, ?string $description = null, ?string $image = null, mixed $published = null, mixed $modified = null, ?string $author = null, ?string $authorUrl = null, ?string $publisher = null, ?string $url = null, string $type = 'Article'): ?array
    {
        if (self::blank($headline)) {
            return null;
        }

        $data = [
            '@context' => 'https://schema.org',
            '@type' => in_array($type, self::ARTICLE_TYPES, true) ? $type : 'Article',
            'headline' => trim((string) $headline),
        ];

        if ($text = Seo::description($description)) {
            $data['description'] = $text;
        }

        if ($imageUrl = Seo::absoluteUrl($image)) {
            $data['image'] = [$imageUrl];
        }

        if ($pageUrl = Seo::absoluteUrl($url)) {
            $data['mainEntityOfPage'] = ['@type' => 'WebPage', '@id' => $pageUrl];
        }

        if ($date = self::date($published)) {
            $data['datePublished'] = $date;
        }

        if ($date = self::date($modified)) {
            $data['dateModified'] = $date;
        }

        if (! self::blank($author)) {
            $person = ['@type' => 'Person', 'name' => trim((string) $author)];

            if ($link = Seo::absoluteUrl($authorUrl)) {
                $person['url'] = $link;
            }

            $data['author'] = $person;
        }

        if (! self::blank($publisher)) {
            $data['publisher'] = ['@type' => 'Organization', 'name' => trim((string) $publisher)];
        }

        return $data;
    }

    /**
     * Brotkrumen. Jeder Eintrag braucht einen Namen; die Adresse darf beim letzten fehlen (die aktuelle Seite).
     *
     * @param  list<array{name?: string, url?: string|null}>  $items
     * @return array<string, mixed>|null
     */
    public static function breadcrumbs(array $items): ?array
    {
        $list = [];

        foreach ($items as $item) {
            $name = is_array($item) ? ($item['name'] ?? null) : null;

            if (self::blank($name)) {
                continue;
            }

            $entry = ['@type' => 'ListItem', 'position' => count($list) + 1, 'name' => trim((string) $name)];

            if ($url = Seo::absoluteUrl($item['url'] ?? null)) {
                $entry['item'] = $url;
            }

            $list[] = $entry;
        }

        return $list === [] ? null : ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
    }

    /**
     * Häufige Fragen. Jeder Eintrag braucht Frage und Antwort (als reiner Text; HTML wird entfernt). Die Kurzform q/a von
     * <milled:faq> gilt ebenso, damit dieselbe Liste für sichtbaren Inhalt und Schema reicht (Befund C7-23).
     *
     * @param  list<array{question?: string, answer?: string, q?: string, a?: string}>  $items
     * @return array<string, mixed>|null
     */
    public static function faq(array $items): ?array
    {
        $entities = [];

        foreach ($items as $item) {
            $question = is_array($item) ? self::plain($item['question'] ?? $item['q'] ?? null) : '';
            $answer = is_array($item) ? self::plain($item['answer'] ?? $item['a'] ?? null) : '';

            if ($question === '' || $answer === '') {
                continue;
            }

            $entities[] = ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer]];
        }

        return $entities === [] ? null : ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $entities];
    }

    /**
     * Eigene Daten: brauchen "@type"; "@context" wird ergänzt.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>|null
     */
    public static function custom(array $schema): ?array
    {
        if (! isset($schema['@type']) || ! is_string($schema['@type']) || trim($schema['@type']) === '') {
            return null;
        }

        return ['@context' => $schema['@context'] ?? 'https://schema.org'] + $schema;
    }

    /**
     * JSON für <script type="application/ld+json">, maskiert gegen "</script>" und "<!--".
     * Ungültiges UTF-8 wird durch U+FFFD ersetzt statt den ganzen Wert stillschweigend auf null zu setzen (Befund C7-55):
     * so bleibt ein Pflichtfeld wie headline erhalten.
     *
     * @param  array<string, mixed>|null  $schema
     */
    public static function json(?array $schema): ?string
    {
        if ($schema === null) {
            return null;
        }

        $json = json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);

        return $json === false ? null : $json;
    }

    private static function blank(mixed $value): bool
    {
        return trim((string) $value) === '';
    }

    private static function plain(mixed $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $value)));
    }

    /**
     * @param  array<int, mixed>  $values
     * @return list<string>
     */
    private static function urls(array $values): array
    {
        return array_values(array_filter(array_map(fn ($value) => Seo::absoluteUrl(is_string($value) ? $value : null), $values)));
    }

    /**
     * Datum im ISO-8601-Format oder null (ungültige Angaben fallen weg).
     */
    private static function date(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->toIso8601String();
        }

        if (self::blank($value)) {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->toIso8601String();
        } catch (Throwable) {
            return null;
        }
    }
}
