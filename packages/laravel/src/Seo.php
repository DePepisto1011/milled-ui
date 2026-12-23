<?php

namespace Milled;

use Illuminate\Support\Str;

/**
 * Milled - Hilfen für die SEO-Komponenten (<milled:seo>, <milled:seo-title>, <milled:seo-meta> usw.)
 *
 * Was: Setzt Titel, Adressen, Beschreibungen, Robots-Angabe und Sprache zusammen, damit die Komponenten nur noch ausgeben.
 * Warum: Die Regeln stehen an einer Stelle und lassen sich testen; die Komponenten geben nur Tags aus, die in den <head> der
 *        App gehören (der <head> selbst bleibt beim Host). Standardwerte stehen in config('milled.seo.*'), jeder Schlüssel ist
 *        optional: site_name, title_suffix, separator, image, author, twitter_site, twitter_creator, theme_color.
 */
class Seo
{
    /** Längste Beschreibung (Zeichen); Suchmaschinen kürzen selbst, aber sehr lange Texte sind nie gewollt. */
    public const DESCRIPTION_LIMIT = 300;

    /**
     * Name der Website: milled.seo.site_name, sonst app.name.
     */
    public static function siteName(): string
    {
        return (string) config('milled.seo.site_name', config('app.name', ''));
    }

    /**
     * Fenstertitel: "Titel – Seitenname". Ohne Titel steht nur der Seitenname.
     *
     * @param  string|false|null  $suffix  null = Standard aus der Config (sonst Seitenname), false oder "" = ohne Zusatz
     */
    public static function title(?string $title, string|false|null $suffix = null, ?string $separator = null): string
    {
        $title = trim((string) $title);
        $suffix = $suffix === null ? (string) config('milled.seo.title_suffix', self::siteName()) : (string) ($suffix ?: '');
        $separator = $separator ?? (string) config('milled.seo.separator', ' - ');

        if ($title === '') {
            return $suffix;
        }

        // Startseite: Titel gleich Zusatz ergäbe "Milled - Milled" (Befund C7-51)
        if ($suffix === '' || strcasecmp($title, trim($suffix)) === 0) {
            return $title;
        }

        return $title.$separator.$suffix;
    }

    /**
     * Absolute Adresse oder null. Erlaubt sind nur http und https; "/bild.png" wird mit der Adresse der App ergänzt.
     * Alles andere (javascript:, data:, Steuerzeichen) wird verworfen.
     */
    public static function absoluteUrl(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || preg_match('/[\x00-\x1F\x7F\s]/', $value)) {
            return null;
        }

        if (str_starts_with($value, '//')) {
            $value = 'https:'.$value;
        }

        $scheme = parse_url($value, PHP_URL_SCHEME);

        if ($scheme === null || $scheme === false) {
            return str_starts_with($value, '/') ? url($value) : null;
        }

        return in_array(strtolower($scheme), ['http', 'https'], true) ? $value : null;
    }

    /**
     * Kanonische Adresse. null = die aktuelle Adresse (siehe currentUrl()), false = keine Angabe.
     */
    public static function canonical(string|false|null $value): ?string
    {
        if ($value === false) {
            return null;
        }

        return self::absoluteUrl($value) ?? ($value === null || $value === '' ? self::currentUrl() : null);
    }

    /**
     * Aktuelle Adresse für Canonical, og:url und hreflang: ohne Suchparameter, außer denen aus config('milled.seo.canonical_query')
     * (Standard: ['page']). So zeigt Seite 2 einer Liste auf sich selbst statt auf Seite 1 (Befund C7-45); page=1 fällt weg,
     * weil Seite 1 dieselbe Adresse wie die Liste ohne Parameter hat.
     */
    public static function currentUrl(): string
    {
        $query = [];

        foreach ((array) config('milled.seo.canonical_query', ['page']) as $key) {
            $value = request()->query((string) $key);

            if (! is_scalar($value) || trim((string) $value) === '' || ($key === 'page' && (string) $value === '1')) {
                continue;
            }

            $query[(string) $key] = (string) $value;
        }

        return url()->current().($query === [] ? '' : '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986));
    }

    /**
     * Beschreibung ohne Zeilenumbrüche und Mehrfach-Leerzeichen, auf DESCRIPTION_LIMIT Zeichen begrenzt.
     */
    public static function description(?string $text): ?string
    {
        // Echte HTML-Tags (<b>, <br/>) entfernen; Text wie "<milled:icon>" (kein HTML-Tag) bleibt als Text stehen
        $text = preg_replace('~</?[a-zA-Z][a-zA-Z0-9]*(?:\s[^<>]*)?/?>~', '', (string) $text);
        $text = trim((string) preg_replace('/\s+/u', ' ', (string) $text));

        return $text === '' ? null : Str::limit($text, self::DESCRIPTION_LIMIT, '…');
    }

    /**
     * Inhalt des robots-Tags, z. B. "noindex, nofollow". Ein eigener Text hat Vorrang; ohne Angaben null (Standard der Suchmaschine).
     */
    public static function robots(bool $noindex = false, bool $nofollow = false, ?string $custom = null): ?string
    {
        $custom = trim((string) $custom);

        if ($custom !== '') {
            return $custom;
        }

        $values = array_filter([$noindex ? 'noindex' : null, $nofollow ? 'nofollow' : null]);

        return $values === [] ? null : implode(', ', $values);
    }

    /**
     * Sprache für Open Graph: "de" wird "de_DE", "en-GB" wird "en_GB".
     */
    public static function locale(?string $locale = null): string
    {
        $locale = str_replace('-', '_', $locale ?: app()->getLocale());

        if (str_contains($locale, '_')) {
            return $locale;
        }

        return [
            'de' => 'de_DE',
            'en' => 'en_US',
            'fr' => 'fr_FR',
            'es' => 'es_ES',
            'it' => 'it_IT',
            'nl' => 'nl_NL',
            'pt' => 'pt_PT',
            'pl' => 'pl_PL',
        ][strtolower($locale)] ?? $locale;
    }

    /**
     * Sprachvarianten der Seite für <link rel="alternate" hreflang="…">: Liste aus [hreflang, Adresse].
     * Ungültige Sprachcodes und Adressen fallen weg, die Schreibweise wird vereinheitlicht ("en-gb" und "en_GB" werden "en-GB");
     * kommt ein Code doppelt vor, gilt der erste (Befund C7-46).
     * Mit $self steht die aktuelle Sprache mit der aktuellen Adresse dabei, wenn sie noch fehlt. Als vorhanden gilt sie auch, wenn
     * nur die Sprache ohne Region dasteht (App "de_DE", Liste "de") oder umgekehrt, oder wenn die aktuelle Adresse schon in der
     * Liste steht. $default ist die Adresse für "x-default" (false = keine). Ohne Angabe: bei einer Sprache deren Adresse, bei
     * mehreren die Adresse der Ersatzsprache der App (config app.fallback_locale), falls sie in der Liste steht (Befund C7-47).
     *
     * @param  array<string, string>  $languages  Sprachcode => Adresse, z. B. ['de' => 'https://example.com/de', 'en' => 'https://example.com/en']
     * @return list<array{0: string, 1: string}>
     */
    public static function alternates(array $languages = [], string|false|null $default = null, bool $self = true): array
    {
        $entries = [];

        foreach ($languages as $code => $address) {
            $code = self::hreflang((string) $code);
            $address = self::absoluteUrl(is_string($address) ? $address : null);

            if ($code !== null && $code !== 'x-default' && $address !== null && ! isset($entries[$code])) {
                $entries[$code] = $address;
            }
        }

        $current = self::hreflang(app()->getLocale());
        $currentUrl = self::currentUrl();

        if ($self && $current !== null && $current !== 'x-default' && self::findLanguage($entries, $current) === null && ! in_array($currentUrl, $entries, true)) {
            $entries[$current] = $currentUrl;
        }

        $defaultUrl = null;

        if ($default !== false) {
            $defaultUrl = self::absoluteUrl($default);

            if ($defaultUrl === null && count($entries) === 1) {
                $defaultUrl = reset($entries);
            } elseif ($defaultUrl === null && count($entries) > 1) {
                $fallback = self::hreflang((string) config('app.fallback_locale', ''));
                $match = $fallback === null ? null : self::findLanguage($entries, $fallback);
                $defaultUrl = $match === null ? null : $entries[$match];
            }
        }

        if ($defaultUrl !== null) {
            $entries['x-default'] = $defaultUrl;
        }

        return array_map(fn (string $code, string $address) => [$code, $address], array_keys($entries), array_values($entries));
    }

    /**
     * Schlüssel eines Eintrags für dieselbe Sprache: zuerst genau ("de-DE"), sonst über den Sprachanteil: "de" passt zu jeder
     * Variante ("de-DE", "de-AT"), "de-DE" nur zum reinen Sprachcode "de". null, wenn die Sprache fehlt.
     *
     * @param  array<string, string>  $entries
     */
    private static function findLanguage(array $entries, string $code): ?string
    {
        if (isset($entries[$code])) {
            return $code;
        }

        $language = explode('-', $code)[0];

        foreach (array_keys($entries) as $key) {
            if ($key === $language || (! str_contains($code, '-') && str_starts_with($key, $language.'-'))) {
                return $key;
            }
        }

        return null;
    }

    /**
     * Sprachcode für hreflang ("de", "en-GB", "zh-Hant-TW", "x-default") oder null. "de_DE" wird "de-DE"; die Schreibweise wird
     * vereinheitlicht: Sprache klein, Schrift mit großem Anfangsbuchstaben, Region groß.
     */
    public static function hreflang(string $code): ?string
    {
        $code = str_replace('_', '-', trim($code));

        if (strcasecmp($code, 'x-default') === 0) {
            return 'x-default';
        }

        if (preg_match('/^[a-zA-Z]{2,3}(-[A-Za-z0-9]{2,8})*$/', $code) !== 1) {
            return null;
        }

        $parts = explode('-', $code);

        foreach ($parts as $index => $part) {
            $parts[$index] = match (true) {
                $index === 0 => strtolower($part),
                strlen($part) === 4 && ctype_alpha($part) => ucfirst(strtolower($part)),
                (strlen($part) === 2 && ctype_alpha($part)) || (strlen($part) === 3 && ctype_digit($part)) => strtoupper($part),
                default => strtolower($part),
            };
        }

        return implode('-', $parts);
    }

    /**
     * Adresse eines Icons: eine ausdrücklich angegebene (absolut oder mit / beginnend), sonst der Standardpfad, wenn die Datei in
     * public/ liegt, sonst null.
     */
    public static function icon(?string $path, string $default): ?string
    {
        if ($path !== null && trim($path) !== '') {
            $path = trim($path);

            // "/favicon.svg" bleibt ein Pfad der eigenen Website (kein Schema, keine Leerzeichen)
            if (str_starts_with($path, '/') && ! str_starts_with($path, '//') && ! preg_match('/[\x00-\x1F\x7F\s]/', $path)) {
                return $path;
            }

            return self::absoluteUrl($path);
        }

        return is_file(public_path(ltrim($default, '/'))) ? $default : null;
    }

    /**
     * Twitter-Kartenart: nur bekannte Arten; ohne Angabe "summary_large_image" mit Bild, sonst "summary".
     */
    public static function twitterCard(?string $card, bool $hasImage): string
    {
        $known = ['summary', 'summary_large_image', 'app', 'player'];

        return in_array($card, $known, true) ? $card : ($hasImage ? 'summary_large_image' : 'summary');
    }

    /**
     * Twitter-Name mit führendem @ (oder null).
     */
    public static function handle(?string $value): ?string
    {
        $value = ltrim(trim((string) $value), '@');

        return preg_match('/^\w{1,15}$/', $value) === 1 ? '@'.$value : null;
    }
}
