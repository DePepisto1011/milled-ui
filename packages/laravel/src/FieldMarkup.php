<?php

namespace Milled;

use Illuminate\View\ComponentAttributeBag;

/**
 * Milled - FieldMarkup
 *
 * Was: Ergänzt Attribute an Eingabeelementen im fertig gerenderten HTML eines Slots, ohne das HTML neu aufzubauen.
 * Warum: <milled:field> und die Gruppen (<milled:checkbox-group>, <milled:radio-group>) kennen ihre Eingabeelemente nur als
 *        Slot. Die Kinder werden vor der Hülle gerendert, und @aware sieht berechnete Werte (Fehler-ID, Hilfetext-ID) nicht.
 *        Früher setzte ein x-init die ARIA-Attribute im Browser; ein Livewire-Morph entfernte sie wieder (Audit C2-01).
 *        Stehen die Attribute im Server-HTML, überleben sie jeden Morph und wirken auch ohne JavaScript.
 *        Es werden nur öffnende Tags umgeschrieben; alle anderen Zeichen bleiben unverändert (Alpine-Attribute, Leerraum).
 */
class FieldMarkup
{
    /** Ein öffnendes Tag. Attributwerte in Anführungszeichen dürfen ">" enthalten (z. B. x-on:click="a > b"). */
    private const TAG = '/<([a-zA-Z][a-zA-Z0-9:-]*)((?:\s+[^\s"\'>\/=]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'=<>`]+))?)*+)(\s*\/?)>/';

    /**
     * Verknüpft das Element mit der ID $id mit Hilfetext und Fehler (aria-describedby, aria-invalid, aria-errormessage, aria-required).
     *
     * Vorhandene Werte bleiben erhalten: aria-describedby wird ergänzt (ohne doppelte IDs), aria-invalid="true" bleibt stehen.
     * Das Ergebnis ist bei gleicher Eingabe immer gleich, auch wenn das HTML die Attribute schon trägt.
     *
     * @param  list<string>  $describedBy  IDs von Hilfetext und Fehler
     */
    public static function describe(string $html, string $id, array $describedBy, ?string $errorId = null, bool $required = false): string
    {
        $done = false;

        return (string) preg_replace_callback(self::TAG, function (array $match) use (&$done, $id, $describedBy, $errorId, $required): string {
            if ($done || self::attribute($match[2], 'id') !== $id) {
                return $match[0];
            }

            $done = true;
            $attributes = $match[2];

            if ($describedBy !== []) {
                $existing = preg_split('/\s+/', trim((string) self::attribute($attributes, 'aria-describedby')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $attributes = self::set($attributes, 'aria-describedby', implode(' ', array_values(array_unique([...$existing, ...$describedBy]))));
            }

            if ($errorId !== null) {
                $attributes = self::set($attributes, 'aria-invalid', 'true');
                $attributes = self::set($attributes, 'aria-errormessage', $errorId);
            }

            if ($required && self::attribute($attributes, 'aria-required') === null) {
                $attributes = self::set($attributes, 'aria-required', 'true');
            }

            return '<'.$match[1].$attributes.$match[3].'>';
        }, $html);
    }

    /**
     * Gibt Feld-Attribute einer Gruppe (wire:model*, x-model*) an jedes passende <input> weiter.
     *
     * Livewire und Alpine lesen den Wert am Eingabeelement, nicht am <fieldset>: Bei Radios teilen sich alle denselben Wert,
     * bei Checkboxen entsteht eine Liste. Elemente mit eigenem wire:model / x-model und "Alle auswählen" bleiben unberührt.
     *
     * @param  'checkbox'|'radio'  $type
     */
    public static function bindGroup(string $html, string $type, ComponentAttributeBag $attributes): string
    {
        $bindings = $attributes->filter(fn ($value, $key) => self::isModel((string) $key));

        if ($bindings->getAttributes() === []) {
            return $html;
        }

        return (string) preg_replace_callback(self::TAG, function (array $match) use ($type, $bindings): string {
            if (strtolower($match[1]) !== 'input'
                || strtolower((string) self::attribute($match[2], 'type')) !== $type
                || self::attribute($match[2], 'data-milled-check-all') !== null
                || preg_match('/\s(wire:model|x-model)[\w.:-]*\s*(=|\s|$)/', $match[2])) {
                return $match[0];
            }

            return '<'.$match[1].$match[2].' '.$bindings->toHtml().$match[3].'>';
        }, $html);
    }

    /** Gehört das Attribut an das Eingabeelement (wire:model, wire:model.live, x-model.number …)? */
    public static function isModel(string $key): bool
    {
        return (bool) preg_match('/^(wire:model|x-model)(\.|$)/', $key);
    }

    /** Wert eines Attributs (dekodiert) oder null, wenn es fehlt. Ein Attribut ohne Wert ergibt "". */
    private static function attribute(string $attributes, string $name): ?string
    {
        if (! preg_match('/\s'.preg_quote($name, '/').'(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+)))?(?=\s|$)/i', $attributes, $match)) {
            return null;
        }

        return html_entity_decode(($match[1] ?? '').($match[2] ?? '').($match[3] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /** Setzt ein Attribut: ersetzt den vorhandenen Wert oder hängt es an. */
    private static function set(string $attributes, string $name, string $value): string
    {
        $pattern = '/(\s)'.preg_quote($name, '/').'(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'=<>`]+))?(?=\s|$)/i';
        $replacement = ' '.$name.'="'.e($value).'"';

        if (preg_match($pattern, $attributes)) {
            return (string) preg_replace_callback($pattern, fn () => $replacement, $attributes, 1);
        }

        return $attributes.$replacement;
    }
}
