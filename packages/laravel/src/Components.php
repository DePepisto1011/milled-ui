<?php

namespace Milled;

/**
 * Milled - Ordner der Blade-Komponenten
 *
 * Was: Liefert alle Ordner, die als <milled:…> registriert werden müssen.
 * Warum: Die Komponenten liegen nach Art sortiert in elements/ (Grundbausteine), components/ (zusammengesetzte Teile)
 *        und layout/ (Seitengerüst); Teile, die zusammengehören, haben einen eigenen Unterordner (z. B. components/table/).
 *        Die Namen bleiben trotzdem kurz: <milled:table-filter>, nicht <milled:components.table.table-filter>.
 *        Der ServiceProvider meldet jeden dieser Ordner an; die Dokumentation liest dieselbe Liste.
 */
class Components
{
    /**
     * Ordner mit den Blade-Dateien der Komponenten (ohne den Ordner der Icons).
     *
     * @return list<string>
     */
    public static function paths(): array
    {
        $root = dirname(__DIR__).'/resources/views';
        $paths = [];

        foreach (['elements', 'components', 'layout'] as $category) {
            $paths[] = $root.'/'.$category;

            foreach (glob($root.'/'.$category.'/*', GLOB_ONLYDIR) ?: [] as $directory) {
                if (basename($directory) !== 'icon') {
                    $paths[] = $directory;
                }
            }
        }

        return $paths;
    }
}
