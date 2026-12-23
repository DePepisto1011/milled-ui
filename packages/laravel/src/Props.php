<?php

namespace Milled;

/**
 * Milled - Props: Werte aus Blade-Attributen einheitlich lesen
 *
 * Was: Kleine, statische Helfer, die Prop-Werte normalisieren (ARCHITECTURE-CONTRACT 4).
 * Warum: In Blade kommt ein Attribut als String an (solid="false"). Mit (bool) oder einer nackten Bedingung
 *        schaltet der String "false" eine Option ein. Jede Komponente liest Booleans deshalb über diesen Helfer.
 */
class Props
{
    /**
     * Ein Boolean-Prop lesen.
     *
     * true, 1, "true", "1", "on", "yes" und "" (nacktes Attribut) ergeben true;
     * false, 0, "false", "0", "off", "no" und null ergeben false. Andere Werte gelten als gesetzt, wenn sie nicht leer sind.
     */
    public static function bool(mixed $value): bool
    {
        if ($value === null || is_bool($value)) {
            return (bool) $value;
        }

        if (is_string($value) && trim($value) === '') {
            return true;
        }

        if (is_string($value) || is_int($value) || is_float($value)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $value;
        }

        return (bool) $value;
    }

    /** Größen der Höhen-Matrix (DESIGN-GUIDELINES 3.1) */
    public const SIZES = ['xs', 'sm', 'md', 'lg', 'xl'];

    /** Semantische Töne (ARCHITECTURE-CONTRACT 4.1) */
    public const TONES = ['neutral', 'primary', 'accent', 'info', 'success', 'warning', 'danger'];

    /**
     * Größe lesen: xs–xl, alte Namen base und default gelten als md (Alias für eine Minor-Version, Vertrag 4.4).
     *
     * @param  list<string>|null  $allowed  Teilmenge, die die Komponente kennt (Standard: alle fünf)
     */
    public static function size(mixed $value, string $default = 'md', ?array $allowed = null): string
    {
        $allowed ??= self::SIZES;
        $size = is_string($value) ? strtolower(trim($value)) : '';

        if (in_array($size, ['base', 'default'], true)) {
            self::deprecated('size="'.$size.'"', 'size="md"');
            $size = 'md';
        }

        return in_array($size, $allowed, true) ? $size : $default;
    }

    /**
     * Ton lesen (neutral, primary, accent, info, success, warning, danger). Unbekannte Werte ergeben den Standard.
     *
     * @param  list<string>|null  $allowed  Teilmenge, die die Komponente kennt
     */
    public static function tone(mixed $value, string $default = 'neutral', ?array $allowed = null): string
    {
        $allowed ??= self::TONES;
        $tone = is_string($value) ? strtolower(trim($value)) : '';

        return in_array($tone, $allowed, true) ? $tone : $default;
    }

    /**
     * Ton aus einem neuen Prop (tone) oder, falls nicht gesetzt, aus dem alten (variant, color) lesen.
     * Ist nur der alte gesetzt, gibt es im Debug-Modus einen Hinweis (Vertrag 4.4).
     *
     * @param  list<string>|null  $allowed
     */
    public static function toneOr(mixed $tone, mixed $legacy, string $legacyName, string $default = 'neutral', ?array $allowed = null): string
    {
        if ($tone !== null && $tone !== '') {
            return self::tone($tone, $default, $allowed);
        }

        if ($legacy !== null && $legacy !== '') {
            self::deprecated($legacyName.'="'.(is_scalar($legacy) ? $legacy : '…').'"', 'tone');

            return self::tone($legacy, $default, $allowed);
        }

        return $default;
    }

    /**
     * Prozess-Status lesen (Vertrag 4.3). $aliases bildet alte Werte auf neue ab (z. B. output-available → done).
     *
     * @param  list<string>  $allowed
     * @param  array<string, string>  $aliases
     */
    public static function status(mixed $value, array $allowed, string $default, array $aliases = []): string
    {
        $status = is_string($value) ? strtolower(trim($value)) : '';
        $status = $aliases[$status] ?? $status;

        return in_array($status, $allowed, true) ? $status : $default;
    }

    /** Hinweis auf einen veralteten Prop oder Wert, nur im Debug-Modus und nur einmal je Text pro Request. */
    public static function deprecated(string $old, string $new): void
    {
        static $seen = [];

        if (! function_exists('config') || ! config('app.debug') || isset($seen[$old])) {
            return;
        }

        $seen[$old] = true;

        if (function_exists('logger')) {
            logger()->debug("Milled: {$old} ist veraltet, bitte {$new} verwenden.");
        }
    }
}
