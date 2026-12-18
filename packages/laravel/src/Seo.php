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
        $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $text)));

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
