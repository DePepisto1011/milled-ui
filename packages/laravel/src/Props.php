<?php

namespace Milled;

/**
 * Milled - Props: Werte aus Blade-Attributen einheitlich lesen
 *
 * Was: Kleine, statische Helfer, die Prop-Werte normalisieren (ARCHITECTURE-CONTRACT 4).
 * Warum: In Blade kommt ein Attribut als String an (solid="false"). Mit (bool) oder einer nackten Bedingung
 *        schaltet der String "false" eine Option ein. Jede Komponente liest Booleans deshalb über diesen Helfer.
 */
class Props
{
    /**
     * Ein Boolean-Prop lesen.
     *
     * true, 1, "true", "1", "on", "yes" und "" (nacktes Attribut) ergeben true;
     * false, 0, "false", "0", "off", "no" und null ergeben false. Andere Werte gelten als gesetzt, wenn sie nicht leer sind.
     */
    public static function bool(mixed $value): bool
    {
        if ($value === null || is_bool($value)) {
            return (bool) $value;
        }

        if (is_string($value) && trim($value) === '') {
            return true;
        }

        if (is_string($value) || is_int($value) || is_float($value)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $value;
        }

        return (bool) $value;
    }
}
