<?php

namespace Milled\Autocomplete;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;

/**
 * Milled - Quelle aus einer Datenbankabfrage
 *
 * Sucht in einer Spalte (LIKE; die Zeichen % und _ im Suchtext sind harmlos) und liefert die ersten Treffer sortiert.
 *
 *     QuerySource::make(City::query(), 'name', description: 'state')
 *     QuerySource::make(DB::table('customers')->where('active', true), 'company', description: 'city')
 *
 * value ist der Text, der beim Auswählen ins sichtbare Feld geschrieben (und mit dem Formular gesendet) wird; Standard: der
 * Wert der Suchspalte. Eine Spalte wie id gehört nicht hierher, sonst steht im Feld "42" statt des Namens (Befund C2-33).
 * Wer die ID braucht, sucht sie beim Speichern über den Text oder hört auf milled-picked und setzt ein eigenes verstecktes Feld.
 *
 * Mit starts() sucht sie nur am Anfang des Textes ("Ber" findet "Berlin", aber nicht "Marienberg"), das nutzt einen Index.
 */
class QuerySource extends Source
{
    protected bool $startsWith = false;

    public function __construct(
        protected EloquentBuilder|Builder $query,
        protected string $column,
        protected ?string $description = null,
        protected ?string $value = null,
    ) {}

    public static function make(EloquentBuilder|Builder $query, string $column, ?string $description = null, ?string $value = null): static
    {
        return new static($query, $column, $description, $value);
    }

    /** Nur am Anfang des Textes suchen. */
    public function starts(bool $startsWith = true): static
    {
        $this->startsWith = $startsWith;

        return $this;
    }

    public function search(string $query): iterable
    {
        $text = trim($query);
        if ($text === '') {
            return [];
        }

        // ! als Escape-Zeichen: gilt in MySQL, PostgreSQL und SQLite gleich (der Backslash nicht)
        $escaped = strtr($text, ['!' => '!!', '%' => '!%', '_' => '!_']);
        $pattern = $this->startsWith ? $escaped.'%' : '%'.$escaped.'%';
        $base = $this->query instanceof EloquentBuilder ? $this->query->getQuery() : $this->query;
        $column = $base->getGrammar()->wrap($this->column);

        $columns = array_values(array_unique(array_filter([$this->column, $this->description, $this->value])));

        return (clone $this->query)
            ->whereRaw("{$column} like ? escape '!'", [$pattern])
            ->orderBy($this->column)
            ->limit($this->limit * 2)
            ->get($columns)
            ->map(fn ($row) => [
                'label' => data_get($row, $this->column),
                'description' => $this->description ? data_get($row, $this->description) : null,
                'value' => $this->value ? data_get($row, $this->value) : data_get($row, $this->column),
            ])
            ->all();
    }
}
