<?php

namespace Milled\Autocomplete;

use Closure;

/**
 * Milled - Quelle aus einer Funktion (siehe Source::using()).
 */
class ClosureSource extends Source
{
    public function __construct(protected Closure $search) {}

    public function search(string $query): iterable
    {
        return ($this->search)($query);
    }
}
