<?php

namespace Milled\Map;

use Milled\Ui;
use RuntimeException;

/**
 * Milled - Kartendaten
 *
 * Was: Lädt die mitgelieferten Karten (packages/ui/maps/world.json und europe.json): Länder als SVG-Pfade in Karteneinheiten.
 * Warum: Die Daten stammen von Natural Earth (Public Domain) und liegen im UI-Paket; sie werden vom Server gelesen, nichts kommt von
 *        einem fremden Server. Neu erzeugen mit: node tools/build-maps.mjs
 */
final class Atlas
{
    /** @var array<string, array<string, mixed>> */
    protected static array $cache = [];

    /** Karten, die es gibt. */
    public const REGIONS = ['world', 'europe'];

    /**
     * @return array{name: string, width: int|float, bounds: array{x: float, y: float, w: float, h: float}, center: array{0: float, 1: float}, countries: list<array{id: string, name: string, d: string}>}
     */
    public static function load(string $region = 'world'): array
    {
        $region = in_array($region, self::REGIONS, true) ? $region : 'world';

        return self::$cache[$region] ??= self::read($region);
    }

    public static function flush(): void
    {
        self::$cache = [];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function read(string $region): array
    {
        $file = Ui::path("maps/{$region}.json");
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        if (! is_array($data) || ! isset($data['countries'], $data['bounds'])) {
            throw new RuntimeException("Milled: Die Kartendaten {$region}.json fehlen oder sind unlesbar (siehe tools/build-maps.mjs).");
        }

        return $data;
    }
}
