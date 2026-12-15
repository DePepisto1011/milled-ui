<?php

namespace Milled\Map;

/**
 * Milled - Projektion der Karte
 *
 * Was: Rechnet Längen- und Breitengrade in die Karteneinheiten von <milled:map> um und bestimmt den sichtbaren Ausschnitt.
 * Warum: Die Karte ist ein SVG aus Natural-Earth-Daten in Mercator-Einheiten (x von 0 bis 1000). Server und Browser müssen dieselben
 *        Orte an dieselbe Stelle setzen; deshalb steht die Rechnung hier und in packages/ui/src/lib/map.js genau gleich.
 *        Es werden keine Kartenkacheln von einem fremden Server geladen.
 */
final class Projection
{
    /** Breite der Karte in Karteneinheiten (die Breitengrade folgen aus der Mercator-Formel). */
    public const SIZE = 1000.0;

    public static function x(float $lng): float
    {
        return ($lng + 180.0) / 360.0 * self::SIZE;
    }

    public static function y(float $lat): float
    {
        $clamped = max(-85.0511, min(85.0511, $lat));

        return (1.0 - log(tan(M_PI / 4.0 + deg2rad($clamped) / 2.0)) / M_PI) / 2.0 * self::SIZE;
    }

    /**
     * @return array{0: float, 1: float}  x und y in Karteneinheiten
     */
    public static function project(float $lng, float $lat): array
    {
        return [self::x($lng), self::y($lat)];
    }

    /** Seitenverhältnis aus 16/9, "16:9", "16/9" oder einer Zahl. */
    public static function ratio(mixed $ratio): float
    {
        if (is_numeric($ratio) && (float) $ratio > 0) {
            return (float) $ratio;
        }

        if (is_string($ratio) && preg_match('/^\s*(\d+(?:\.\d+)?)\s*[\/:]\s*(\d+(?:\.\d+)?)\s*$/', $ratio, $match) && (float) $match[2] > 0) {
            return (float) $match[1] / (float) $match[2];
        }

        return 16 / 9;
    }

    /**
     * Sichtbarer Ausschnitt: Zoom 1 zeigt die ganze Breite der Karte, jede Stufe halbiert sie; die Mitte wird in die Karte geschoben.
     *
     * @param  array{x: float, y: float, w: float, h: float}  $bounds  Grenzen der Karte
     * @param  array{0: float, 1: float}|null  $center  [Länge, Breite]; ohne Angabe die Mitte der Karte
     * @return array{x: float, y: float, w: float, h: float}
     */
    public static function view(array $bounds, ?array $center, float $zoom, float $ratio): array
    {
        $zoom = max(1.0, $zoom);
        $ratio = $ratio > 0 ? $ratio : 16 / 9;

        $width = $bounds['w'] / (2 ** ($zoom - 1));
        $height = $width / $ratio;
        // Höher als die Karte geht nicht: dann bestimmt die Höhe den Ausschnitt
        if ($height > $bounds['h']) {
            $height = $bounds['h'];
            $width = $height * $ratio;
        }

        [$cx, $cy] = $center ? self::project((float) $center[0], (float) $center[1]) : [$bounds['x'] + $bounds['w'] / 2, $bounds['y'] + $bounds['h'] / 2];

        $x = $width >= $bounds['w'] ? $bounds['x'] + ($bounds['w'] - $width) / 2 : min(max($cx - $width / 2, $bounds['x']), $bounds['x'] + $bounds['w'] - $width);
        $y = $height >= $bounds['h'] ? $bounds['y'] + ($bounds['h'] - $height) / 2 : min(max($cy - $height / 2, $bounds['y']), $bounds['y'] + $bounds['h'] - $height);

        return ['x' => $x, 'y' => $y, 'w' => $width, 'h' => $height];
    }

    /**
     * Ausschnitt einer Karte aus den Angaben von <milled:map> (auch von deren Markierungen und Linien benutzt).
     *
     * @param  array{0: float, 1: float}|null  $center
     * @return array{x: float, y: float, w: float, h: float}
     */
    public static function viewFor(string $region, ?array $center, float $zoom, mixed $ratio): array
    {
        $atlas = Atlas::load($region);

        return self::view($atlas['bounds'], $center ?? $atlas['center'], $zoom, self::ratio($ratio));
    }

    /**
     * Lage eines Ortes im Ausschnitt in Prozent.
     *
     * @param  array{x: float, y: float, w: float, h: float}  $view
     * @return array{left: float, top: float}
     */
    public static function percent(float $x, float $y, array $view): array
    {
        return ['left' => ($x - $view['x']) / $view['w'] * 100, 'top' => ($y - $view['y']) / $view['h'] * 100];
    }

    /** Ausschnitt als Wert für das SVG-Attribut viewBox. */
    public static function viewBox(array $view): string
    {
        return implode(' ', array_map(fn ($value) => rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.'), [$view['x'], $view['y'], $view['w'], $view['h']]));
    }
}
