<?php

namespace Milled;

/**
 * Milled – Icons
 *
 * Was: Findet zu einem Icon-Namen die passende SVG-Datei und liefert sie schlank zurück (für <milled:icon>).
 * Warum: Die Icons liegen als reine SVG-Dateien im Paket (icons/<set>/<variante>/<name>.svg). Das ist schneller und
 *        übersichtlicher als eine Blade-Datei je Icon und erlaubt mehrere Sets:
 *          - heroicons (mitgeliefert, komplett): Varianten outline (Standard), solid, mini (20 px), micro (16 px)
 *          - tabler, lucide (mitgeliefert: die Gegenstücke zu allen Heroicons-Namen, siehe icons/map.json)
 *
 * Schreibweisen:
 *   <milled:icon name="trash" />                 Icon im aktiven Set (Preset-Option "Icons", sonst Heroicons)
 *   <milled:icon name="trash" variant="solid" /> gefüllt (Tabler: filled; Lucide hat nur Umrisse)
 *   <milled:icon name="tabler:brand-github" />   beliebiges Icon eines Sets mit seinem eigenen Namen; was nicht im Paket
 *                                                liegt, wird in node_modules der App gesucht (@tabler/icons bzw. lucide-static)
 *
 * Aktives Set: Das Preset der App bestimmt es. Weil der Seiteninhalt vor dem <head> gerendert wird, fragt Milled den
 * Preset-Code über presetUsing() ab (z. B. aus dem Cookie), statt auf <milled:preset> zu warten.
 */
final class Icons
{
    /** Verfügbare Sets in der Reihenfolge der Preset-Option (Index = Ziffer im Preset-Code). */
    public const SETS = ['heroicons', 'tabler', 'lucide'];

    /** Varianten von Heroicons; andere Sets kennen nur outline und (Tabler) filled. */
    public const VARIANTS = ['outline', 'solid', 'mini', 'micro'];

    /** @var array<string, array{attrs: array<string, string>, inner: string}|null> */
    private static array $cache = [];

    /** @var array<string, array{tabler: ?string, tablerFilled: ?string, lucide: ?string}>|null */
    private static ?array $map = null;

    /** @var (\Closure(): ?string)|null liefert den Preset-Code der aktuellen Anfrage */
    private static ?\Closure $presetResolver = null;

    /** Ordner mit den mitgelieferten Icons. */
    public static function root(): string
    {
        return Ui::path('icons');
    }

    /**
     * Woher der Preset-Code der Anfrage kommt (z. B. Cookie oder ?preset=), damit Icons das gewählte Set nutzen.
     *
     * @param  (\Closure(): ?string)|null  $resolver
     */
    public static function presetUsing(?\Closure $resolver): void
    {
        self::$presetResolver = $resolver;
    }

    /** Aktives Set für Icons ohne Präfix: aus dem Preset-Code (Anhang i0/i1/i2), sonst heroicons. */
    public static function activeSet(): string
    {
        $code = self::$presetResolver ? (string) (self::$presetResolver)() : '';

        return self::setFromCode($code);
    }

    /** Set aus einem Preset-Code lesen; der Anhang "i" + Ziffer steht ganz hinten (z. B. m1583106s2i1). */
    public static function setFromCode(string $code): string
    {
        $code = strtolower(trim($code));
        if (strlen($code) > 8 && preg_match('/i([0-9a-z])(?:l[0-9a-z])?(?:x(?:z[0-9a-f]{6}|[0-9a-z]))?$/', $code, $match)) {
            return self::SETS[intval($match[1], 36)] ?? 'heroicons';
        }

        return 'heroicons';
    }

    /**
     * Icon als Teile für das SVG-Element: Attribute (viewBox, fill, stroke …) und Inhalt; null, wenn es das Icon nicht gibt.
     *
     * @return array{attrs: array<string, string>, inner: string, id: string}|null
     */
    public static function get(string $name, ?string $variant = null, ?string $set = null): ?array
    {
        $explicit = false;
        if (str_contains($name, ':')) {
            [$set, $name] = explode(':', $name, 2);
            $explicit = true;
        }
        // Eigene Sets (z. B. milled:artikel) gibt es nur mit Präfix und nur in ihrem Ordner
        if ($explicit && array_key_exists((string) $set, self::customSets())) {
            return self::getCustom((string) $set, $name, $variant);
        }
        $set = in_array($set, self::SETS, true) ? $set : ($set === null ? self::activeSet() : 'heroicons');
        $variant = in_array($variant, self::VARIANTS, true) ? $variant : 'outline';
        if (! preg_match('/^[a-z0-9-]+$/', $name)) {
            return null;
        }

        foreach (self::candidates($name, $variant, $set, $explicit) as [$file, $id]) {
            if (! array_key_exists($file, self::$cache)) {
                self::$cache[$file] = is_file($file) ? self::parse((string) file_get_contents($file)) : null;
            }
            if (self::$cache[$file] !== null) {
                return self::$cache[$file] + ['id' => $id];
            }
        }

        return null;
    }

    /** @var array<string, string>|null eigene Sets: Name => Ordner mit <variante>/<name>.svg */
    private static ?array $customSets = null;

    /**
     * Eigenes Icon-Set am System anmelden: Ordner mit outline/<name>.svg (und optional solid/, mini/, micro/).
     * Danach gilt <milled:icon name="meinset:name" />. Eigene Sets erscheinen nicht in der Preset-Auswahl,
     * sie sind nur mit Präfix erreichbar und ersetzen damit nie das Set der Seite.
     */
    public static function registerSet(string $name, string $directory): void
    {
        if (! preg_match('/^[a-z0-9-]+$/', $name) || in_array($name, self::SETS, true)) {
            throw new \InvalidArgumentException("Milled: ungültiger Name für ein eigenes Icon-Set [{$name}].");
        }
        self::customSets();
        self::$customSets[$name] = rtrim($directory, '/\\');
        self::$cache = [];
    }

    /** Eigene Sets mit dem mitgelieferten Set "milled" (Icons der Galerie). @return array<string, string> */
    public static function customSets(): array
    {
        return self::$customSets ??= ['milled' => self::root().'/milled'];
    }

    /** @return array{attrs: array<string, string>, inner: string, id: string}|null */
    private static function getCustom(string $set, string $name, ?string $variant): ?array
    {
        if (! preg_match('/^[a-z0-9-]+$/', $name)) {
            return null;
        }
        $variant = in_array($variant, self::VARIANTS, true) ? $variant : 'outline';
        $folder = self::customSets()[$set];

        foreach (array_unique([$variant, 'outline']) as $try) {
            $file = "{$folder}/{$try}/{$name}.svg";
            if (! array_key_exists($file, self::$cache)) {
                self::$cache[$file] = is_file($file) ? self::parse((string) file_get_contents($file)) : null;
            }
            if (self::$cache[$file] !== null) {
                return self::$cache[$file] + ['id' => "{$set}:{$name}"];
            }
        }

        return null;
    }

    /** Alle Namen eines mitgelieferten Sets und einer Variante (für die Docs). @return list<string> */
    public static function names(string $set = 'heroicons', string $variant = 'outline'): array
    {
        $folder = self::customSets()[$set] ?? self::root()."/{$set}";

        return array_map(fn (string $file) => basename($file, '.svg'), glob("{$folder}/{$variant}/*.svg") ?: []);
    }

    /**
     * Dateien, die der Reihe nach probiert werden: das gewünschte Set, danach Heroicons als Rückfall
     * (nur bei Namen ohne Präfix, damit Komponenten nie ohne Icon dastehen).
     *
     * @return list<array{0: string, 1: string}>
     */
    private static function candidates(string $name, string $variant, string $set, bool $explicit): array
    {
        $root = self::root();
        $filled = $variant !== 'outline';
        $list = [];

        if ($set === 'tabler' || $set === 'lucide') {
            $own = $explicit ? $name : (self::map()[$name][$set === 'tabler' ? ($filled ? 'tablerFilled' : 'tabler') : 'lucide'] ?? null);
            // Tabler gefüllt ohne Gegenstück: dann der Umriss desselben Motivs
            if (! $explicit && $own === null && $set === 'tabler' && $filled) {
                $own = self::map()[$name]['tabler'] ?? null;
                $filled = false;
            }
            if ($own !== null) {
                $folder = $set === 'tabler' ? ($filled ? 'filled' : 'outline') : 'outline';
                $list[] = ["{$root}/{$set}/{$folder}/{$own}.svg", "{$set}:{$own}"];
                // Volle Sets aus der App (npm), wenn ein Icon nicht mitgeliefert ist
                $list[] = [$set === 'tabler'
                    ? base_path("node_modules/@tabler/icons/icons/{$folder}/{$own}.svg")
                    : base_path("node_modules/lucide-static/icons/{$own}.svg"), "{$set}:{$own}"];
            }
            if ($explicit) {
                return $list;
            }
        }

        $list[] = ["{$root}/heroicons/{$variant}/{$name}.svg", "heroicons:{$name}"];
        $list[] = ["{$root}/heroicons/outline/{$name}.svg", "heroicons:{$name}"];

        return $list;
    }

    /** @return array<string, array{tabler: ?string, tablerFilled: ?string, lucide: ?string}> */
    private static function map(): array
    {
        return self::$map ??= is_file(self::root().'/map.json')
            ? (json_decode((string) file_get_contents(self::root().'/map.json'), true) ?: [])
            : [];
    }

    /**
     * SVG-Text in Attribute und Inhalt zerlegen. Übernimmt nur Darstellungs-Attribute (keine Größe, Klassen oder Skripte);
     * Kommentare und der unsichtbare Rahmen-Pfad von Tabler fallen weg.
     *
     * @return array{attrs: array<string, string>, inner: string}|null
     */
    private static function parse(string $svg): ?array
    {
        $svg = trim(preg_replace('/<!--.*?-->/s', '', $svg));
        if (! preg_match('/^<svg([^>]*)>(.*)<\/svg>$/s', $svg, $match)) {
            return null;
        }
        preg_match_all('/([a-zA-Z:-]+)="([^"]*)"/', $match[1], $pairs, PREG_SET_ORDER);
        $allowed = ['viewBox', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin'];
        $attrs = [];
        foreach ($pairs as [, $key, $value]) {
            if (in_array($key, $allowed, true)) {
                $attrs[$key] = $value;
            }
        }
        $inner = preg_replace(['/<path stroke="none" d="M0 0h24v24H0z" fill="none"\s*\/>/', '/\s*\n\s*/', '/<script.*?<\/script>/is', '/\son\w+="[^"]*"/i'], ['', '', '', ''], $match[2]);

        return ['attrs' => $attrs, 'inner' => trim($inner)];
    }
}
