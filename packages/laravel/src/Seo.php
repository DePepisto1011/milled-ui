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

        return $suffix === '' ? $title : $title.$separator.$suffix;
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
     * Kanonische Adresse. null = die aktuelle Adresse ohne Suchparameter, false = keine Angabe.
     */
    public static function canonical(string|false|null $value): ?string
    {
        if ($value === false) {
            return null;
        }

        return self::absoluteUrl($value) ?? ($value === null || $value === '' ? url()->current() : null);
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
     * Ungültige Sprachcodes und Adressen fallen weg. Mit $self steht die aktuelle Sprache mit der aktuellen Adresse dabei, wenn
     * sie nicht schon in $languages vorkommt; $default ist die Adresse für "x-default" (false = keine, null = bei nur einer Sprache
     * die aktuelle Adresse).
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

            if ($code !== null && $address !== null) {
                $entries[$code] = $address;
            }
        }

        $current = self::hreflang(app()->getLocale());

        if ($self && $current !== null && ! isset($entries[$current])) {
            $entries[$current] = url()->current();
        }

        $defaultUrl = $default === false ? null : (self::absoluteUrl($default) ?? (count($entries) === 1 ? reset($entries) : null));

        if ($defaultUrl !== null) {
            $entries['x-default'] = $defaultUrl;
        }

        return array_map(fn (string $code, string $address) => [$code, $address], array_keys($entries), array_values($entries));
    }

    /**
     * Sprachcode für hreflang ("de", "en-GB", "x-default") oder null; "de_DE" wird "de-DE".
     */
    public static function hreflang(string $code): ?string
    {
        $code = str_replace('_', '-', trim($code));

        return preg_match('/^(x-default|[a-zA-Z]{2,3}(-[A-Za-z0-9]{2,8})*)$/', $code) === 1 ? $code : null;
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
