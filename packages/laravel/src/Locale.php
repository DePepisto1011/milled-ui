<?php

namespace Milled;

/**
 * Milled - Sprachwahl (für <milled:language-switcher>, Route::milledLocale() und die Middleware SetLocale)
 *
 * Was: Kennt die Sprachen der App (config('milled.locales'), Standard de und en), ihre Beschriftungen und Flaggen und prüft eine Wahl.
 * Warum: Nur geprüfte Sprachcodes landen im Cookie und in app()->setLocale(); alles andere wird verworfen.
 */
class Locale
{
    /** Name des Cookies, in dem die gewählte Sprache steht (ein Jahr) */
    public const COOKIE = 'milled_locale';

    /** Standard-Beschriftungen (in der jeweiligen Sprache selbst) */
    public const LABELS = [
        'de' => 'Deutsch',
        'en' => 'English',
        'fr' => 'Français',
        'es' => 'Español',
        'it' => 'Italiano',
        'nl' => 'Nederlands',
        'pt' => 'Português',
        'pl' => 'Polski',
    ];

    /** Land der Flagge je Sprache (Englisch zeigt Großbritannien, Portugiesisch Portugal) */
    public const FLAGS = [
        'de' => 'de',
        'en' => 'gb',
        'fr' => 'fr',
        'es' => 'es',
        'it' => 'it',
        'nl' => 'nl',
        'pt' => 'pt',
        'pl' => 'pl',
    ];

    /**
     * Erlaubte Sprachen als Liste von Codes (config milled.locales, Standard de und en).
     *
     * @return list<string>
     */
    public static function allowed(): array
    {
        $configured = (array) config('milled.locales', ['de', 'en']);

        return array_values(array_filter($configured, fn ($code) => is_string($code) && preg_match('/^[a-z]{2,3}(_[A-Za-z]{2})?$/', $code) === 1));
    }

    /**
     * Der Code, wenn er erlaubt ist, sonst null.
     */
    public static function valid(mixed $code): ?string
    {
        return is_string($code) && in_array($code, self::allowed(), true) ? $code : null;
    }

    /**
     * Sprachen mit Beschriftung: Code => Name.
     *
     * @return array<string, string>
     */
    public static function languages(): array
    {
        $labels = (array) config('milled.locale_labels', []);

        return collect(self::allowed())->mapWithKeys(fn (string $code) => [$code => (string) ($labels[$code] ?? self::LABELS[$code] ?? strtoupper($code))])->all();
    }
}
