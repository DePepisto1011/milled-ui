<?php

namespace Milled;

use RuntimeException;

/**
 * Milled - Ort des UI-Pakets (@milled/ui)
 *
 * Was: Findet den Ordner von @milled/ui, in dem CSS, Presets (src/presets.json) und die Icon-Dateien (icons/) liegen.
 * Warum: Die Laravel-Schicht braucht einige dieser Dateien auch auf dem Server (Icons als SVG, die Werte des Preset-Baukastens),
 *        das Paket selbst liegt aber je nach Einsatz woanders. Gesucht wird der Reihe nach:
 *          1. config('milled.ui_path')                  ausdrücklich gesetzt
 *          2. ../ui neben diesem Paket                  Entwicklung im Milled-Repository (packages/ui und packages/laravel)
 *          3. node_modules/@milled/ui der App           normale Installation (npm install @milled/ui)
 *          4. ui/ im Paket selbst                       mitgeliefertes Abbild (Release-Archiv ohne node_modules)
 */
class Ui
{
    protected static ?string $root = null;

    /** @var array<string, array<string, mixed>> */
    protected static array $presets = [];

    /**
     * Absoluter Pfad zum UI-Paket oder, mit $relative, zu einer Datei darin (z. B. "src/presets.json").
     */
    public static function path(string $relative = ''): string
    {
        $root = self::$root ??= self::locate();

        return $relative === '' ? $root : $root.'/'.ltrim($relative, '/');
    }

    /**
     * Inhalt von presets.json, einmal je Datei gelesen und dekodiert (Befund C2-84): <milled:preset> steht oft mehrmals auf einer
     * Seite (Kopf, Vorschau-Bereiche), und in einem Worker-Prozess (Octane, Queue) gilt der Cache über Requests hinweg.
     *
     * @param  string|null  $file  eigene Datei (Standard: src/presets.json im UI-Paket)
     * @return array<string, mixed>
     */
    public static function presets(?string $file = null): array
    {
        $file ??= self::path('src/presets.json');

        return self::$presets[$file] ??= (array) json_decode((string) file_get_contents($file), true);
    }

    /**
     * Gefundenen Ort und gelesene Presets vergessen (z. B. in Tests, wenn sich die Konfiguration ändert).
     */
    public static function flush(): void
    {
        self::$root = null;
        self::$presets = [];
    }

    protected static function locate(): string
    {
        $candidates = [
            function_exists('config') ? config('milled.ui_path') : null,
            dirname(__DIR__, 2).'/ui',
            function_exists('base_path') ? base_path('node_modules/@milled/ui') : null,
            dirname(__DIR__).'/ui',
        ];

        foreach (array_filter($candidates) as $candidate) {
            if (is_file($candidate.'/package.json') && is_dir($candidate.'/src')) {
                return str_replace('\\', '/', (string) realpath($candidate));
            }
        }

        throw new RuntimeException('Milled: Das UI-Paket @milled/ui wurde nicht gefunden. Führe "npm install @milled/ui" aus oder setze milled.ui_path.');
    }
}
