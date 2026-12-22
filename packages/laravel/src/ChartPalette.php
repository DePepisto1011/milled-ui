<?php

namespace Milled;

/**
 * Milled - Farben der Diagramm-Reihen
 *
 * Was: Macht aus der Liste `colors` eines Diagramms die CSS-Variablen --milled-chart-1 bis -5 für das Diagramm.
 * Warum: Die Palette folgt der Primärfarbe des Presets. Wer eine Reihe gezielt anders färben will (z. B. die zweite Reihe in der
 *        Akzentfarbe), nennt "primary", "accent" oder einen CSS-Farbwert; ungültige Angaben werden ausgelassen, damit nichts
 *        Fremdes in das style-Attribut gelangt.
 */
class ChartPalette
{
    /**
     * Kurzformen für die Theme-Farben (folgen Preset, Frost und Graphite). Statusfarben nutzen die Töne, die als Grafik
     * mindestens 3 : 1 zur Fläche haben: Warnung deshalb warning-text (warning selbst hat auf Weiß nur 2,94 : 1).
     */
    protected const TOKENS = [
        'primary' => 'var(--color-milled-primary)',
        'accent' => 'var(--color-milled-accent)',
        'info' => 'var(--color-milled-info)',
        'success' => 'var(--color-milled-success)',
        'warning' => 'var(--color-milled-warning-text)',
        'danger' => 'var(--color-milled-danger)',
        'neutral' => 'var(--color-milled-muted)',
    ];

    /**
     * Inhalt eines style-Attributs, z. B. "--milled-chart-2: var(--color-milled-accent);" (leer ohne gültige Farben).
     *
     * @param  array<int, string|null>|string|null  $colors  Farben der Reihen 1 bis 5 in dieser Reihenfolge; null/leer = Standard der Reihe
     */
    public static function style(array|string|null $colors): string
    {
        $list = is_array($colors) ? array_values($colors) : array_map('trim', explode(',', (string) $colors));
        $style = [];

        foreach (array_slice($list, 0, 5) as $index => $color) {
            $value = self::value((string) $color);

            if ($value !== null) {
                $style[] = '--milled-chart-'.($index + 1).': '.$value.';';
            }
        }

        return implode(' ', $style);
    }

    /** Gültiger CSS-Farbwert oder null. */
    protected static function value(string $color): ?string
    {
        $color = trim($color);

        if ($color === '') {
            return null;
        }

        if (isset(self::TOKENS[strtolower($color)])) {
            return self::TOKENS[strtolower($color)];
        }

        $valid = preg_match('/^(#[0-9a-f]{3,8}|[a-z]+|var\(--[\w-]+\)|(?:rgb|hsl|hwb|lab|lch|oklab|oklch|color-mix)a?\([^;{}<>"\'\\\\]*\))$/i', $color) === 1;

        return $valid ? $color : null;
    }
}
