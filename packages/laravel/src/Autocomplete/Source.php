<?php

namespace Milled\Autocomplete;

use Closure;
use Stringable;

/**
 * Milled - Quelle für Vorschläge eines Autocomplete
 *
 * Was: Beantwortet "Was passt zu diesem Text?" mit einer Liste von Vorschlägen (Text, Beschreibung, Wert).
 * Warum: Eine Quelle lässt sich auf zwei Wegen nutzen: als Route für <milled:autocomplete filter="remote" url="…"> (Route::milledAutocomplete())
 *        oder in einer Livewire-Komponente als :options="$quelle->options($text)" bei filter="server".
 *
 *     $orte = ListSource::make(['Berlin', 'Bremen', ['label' => 'Bonn', 'description' => 'Nordrhein-Westfalen']])->limit(6);
 *     Route::milledAutocomplete('/orte', $orte)->middleware('auth');
 *     // oder eigene Quelle: Source::using(fn (string $text) => City::where('name', 'like', "{$text}%")->pluck('name'))
 *
 * Eigene Quellen erweitern diese Klasse und liefern in search() Texte, Arrays oder Objekte mit label (oder name/title), description und value.
 */
abstract class Source
{
    /** Höchstens so viele Vorschläge werden geliefert. */
    protected int $limit = 8;

    /**
     * Rohe Treffer zum Suchtext: Texte, Arrays oder Objekte.
     *
     * @return iterable<mixed>
     */
    abstract public function search(string $query): iterable;

    public function limit(int $limit): static
    {
        $this->limit = max(1, $limit);

        return $this;
    }

    /**
     * Vereinheitlichte Vorschläge, bereit für :options von <milled:autocomplete> oder als JSON.
     *
     * @return list<array{label: string, description: string|null, value: string}>
     */
    public function options(string $query): array
    {
        return self::normalize($this->search($query), $this->limit);
    }

    /** Quelle aus einer Funktion: fn (string $text) => Liste. */
    public static function using(Closure $search): ClosureSource
    {
        return new ClosureSource($search);
    }

    /**
     * Treffer vereinheitlichen und begrenzen: Einträge ohne Text fallen weg, doppelte Werte zählen einmal.
     *
     * @param  iterable<mixed>  $items
     * @return list<array{label: string, description: string|null, value: string}>
     */
    public static function normalize(iterable $items, int $limit = 8): array
    {
        $out = [];
        $seen = [];

        foreach ($items as $item) {
            if (is_object($item) && ! $item instanceof Stringable) {
                $item = method_exists($item, 'toArray') ? $item->toArray() : get_object_vars($item);
            }

            $array = is_array($item) ? $item : null;
            $label = trim((string) ($array ? ($array['label'] ?? $array['name'] ?? $array['title'] ?? '') : $item));
            if ($label === '') {
                continue;
            }

            $value = (string) ($array['value'] ?? $label);
            if (isset($seen[$value])) {
                continue;
            }
            $seen[$value] = true;

            $description = isset($array['description']) && $array['description'] !== '' ? (string) $array['description'] : null;
            $out[] = ['label' => $label, 'description' => $description, 'value' => $value];

            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }
}
