<?php

namespace Milled\Autocomplete;

use Illuminate\Support\Str;

/**
 * Milled - Quelle aus einer festen Liste
 *
 * Findet Einträge, deren Text oder Beschreibung den Suchtext enthält (ohne Groß-/Kleinschreibung und ohne Umlaut-Unterschiede:
 * "munchen" findet "München"). Einträge, die mit dem Suchtext beginnen, stehen vorn.
 *
 *     ListSource::make(['Berlin', 'Bremen', ['label' => 'Bonn', 'description' => 'NRW']])
 */
class ListSource extends Source
{
    /** @param  iterable<mixed>  $items */
    public function __construct(protected iterable $items) {}

    /** @param  iterable<mixed>  $items */
    public static function make(iterable $items): static
    {
        return new static($items);
    }

    public function search(string $query): iterable
    {
        $needle = self::fold($query);
        if ($needle === '') {
            return [];
        }

        $starts = [];
        $contains = [];

        foreach (self::normalize($this->items, PHP_INT_MAX) as $item) {
            $label = self::fold($item['label']);

            if (str_starts_with($label, $needle)) {
                $starts[] = $item;
            } elseif (str_contains($label.' '.self::fold((string) $item['description']), $needle)) {
                $contains[] = $item;
            }
        }

        return [...$starts, ...$contains];
    }

    protected static function fold(string $text): string
    {
        return Str::lower(Str::ascii(trim($text)));
    }
}
