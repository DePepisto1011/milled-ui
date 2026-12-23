<?php

namespace Milled\Table;

use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Milled\Props;

/**
 * Milled - Spalte einer <milled:data-table>
 *
 * Was: Beschreibt eine Spalte: welcher Wert aus der Zeile kommt, wie er aussieht und was man damit tun kann (sortieren, filtern).
 * Warum: Statt jede Zelle in Blade zu schreiben, definiert man die Spalten einmal in PHP und gibt die Daten dazu.
 *
 *     use Milled\Table\Column;
 *
 *     $columns = [
 *         Column::make('name', 'Name')->sortable()->rowHeader(),
 *         Column::make('role', 'Rolle')->filterable(),
 *         Column::make('projects', 'Projekte')->sortable()->align('end'),
 *         Column::make('since', 'Seit')->sortable()->format(fn ($value) => $value->translatedFormat('j. F Y'))->sortBy(fn ($value) => $value->toDateString()),
 *         Column::make('status', 'Status')->filterable()->badge(['aktiv' => 'success', 'gesperrt' => 'danger']),
 *         Column::make('actions', '')->cell(fn ($row) => view('members.actions', ['member' => $row]))->hideable(false),
 *     ];
 *
 * Die Werte werden mit data_get() gelesen (Arrays, Objekte, Eloquent-Modelle, Punkt-Schreibweise wie "team.name").
 * Eigene Zellen mit cell() dürfen HTML liefern (HtmlString, View, Htmlable); alles andere wird maskiert.
 * Statt Column::make() geht auch ein Array mit denselben Namen: ['key' => 'name', 'label' => 'Name', 'sortable' => true].
 */
class Column
{
    public bool $sortable = false;

    public bool $filterable = false;

    public bool $hidden = false;

    public bool $hideable = true;

    public bool $rowHeader = false;

    /** start | center | end */
    public string $align = 'start';

    public ?string $class = null;

    protected ?Closure $format = null;

    protected ?Closure $sort = null;

    protected ?Closure $filter = null;

    protected ?Closure $cell = null;

    /** @var array<string, string>|Closure|null */
    protected array|Closure|null $badge = null;

    public function __construct(public string $key, public ?string $label = null)
    {
        $this->label ??= Str::headline(Str::afterLast($key, '.'));
    }

    public static function make(string $key, ?string $label = null): static
    {
        return new static($key, $label);
    }

    /**
     * Spalte aus einem Array bauen oder eine fertige Spalte durchreichen.
     *
     * @param  self|array<string, mixed>  $column
     */
    public static function from(self|array $column): static
    {
        if ($column instanceof self) {
            return $column;
        }

        $new = static::make((string) ($column['key'] ?? ''), $column['label'] ?? null);

        foreach (['sortable', 'filterable', 'hidden', 'hideable', 'rowHeader'] as $flag) {
            if (array_key_exists($flag, $column)) {
                $new->{$flag} = (bool) $column[$flag];
            }
        }
        foreach (['align' => 'align', 'class' => 'class'] as $property => $method) {
            if (isset($column[$property])) {
                $new->{$method}($column[$property]);
            }
        }
        foreach (['format', 'sortBy', 'filterBy', 'cell', 'badge'] as $method) {
            if (isset($column[$method])) {
                $new->{$method}($column[$method]);
            }
        }

        return $new;
    }

    /** Klick auf die Kopfzelle sortiert. */
    public function sortable(bool $sortable = true): static
    {
        $this->sortable = $sortable;

        return $this;
    }

    /** Die Spalte bekommt einen Filter über der Tabelle (mit allen Werten der Spalte). */
    public function filterable(bool $filterable = true): static
    {
        $this->filterable = $filterable;

        return $this;
    }

    /** Die Spalte ist anfangs ausgeblendet (über das Spalten-Menü einblendbar). */
    public function hidden(bool $hidden = true): static
    {
        $this->hidden = $hidden;

        return $this;
    }

    /** false = die Spalte lässt sich nicht ausblenden (z. B. Name oder Aktionen). */
    public function hideable(bool $hideable = true): static
    {
        $this->hideable = $hideable;

        return $this;
    }

    /** Die Zellen dieser Spalte sind fett (der Name der Zeile). */
    public function rowHeader(bool $rowHeader = true): static
    {
        $this->rowHeader = $rowHeader;

        return $this;
    }

    /** Ausrichtung von Kopf und Zellen: start, center oder end (z. B. Zahlen). */
    public function align(string $align): static
    {
        $this->align = in_array($align, ['start', 'center', 'end'], true) ? $align : 'start';

        return $this;
    }

    /** Zusätzliche CSS-Klassen für die Zellen. */
    public function class(string $class): static
    {
        $this->class = $class;

        return $this;
    }

    /**
     * Anzeige des Werts: fn ($value, $row) => string. Das Ergebnis wird maskiert.
     */
    public function format(Closure $format): static
    {
        $this->format = $format;

        return $this;
    }

    /**
     * Wert, nach dem sortiert wird, wenn er vom Anzeigetext abweicht (z. B. ISO-Datum): fn ($value, $row) => string|int.
     */
    public function sortBy(Closure $sort): static
    {
        $this->sort = $sort;

        return $this;
    }

    /**
     * Wert, nach dem gefiltert wird, wenn er vom Anzeigetext abweicht: fn ($value, $row) => string.
     */
    public function filterBy(Closure $filter): static
    {
        $this->filter = $filter;

        return $this;
    }

    /**
     * Wert als Badge zeigen. Entweder eine Zuordnung Wert => Ton (success, warning, danger, info, neutral)
     * oder fn ($value, $row) => Ton. Gefiltert wird nach dem Wert.
     *
     * @param  array<string, string>|Closure  $variants
     */
    public function badge(array|Closure $variants): static
    {
        $this->badge = $variants;

        return $this;
    }

    /**
     * Eigene Zelle: fn ($row) => HtmlString|View|Htmlable|string. HTML darf hier roh sein, einfacher Text wird maskiert.
     */
    public function cell(Closure $cell): static
    {
        $this->cell = $cell;

        return $this;
    }

    // ----- Werte für die Ausgabe -----

    public function value(mixed $row): mixed
    {
        return data_get($row, $this->key);
    }

    /** Angezeigter Text (maskiert erst bei der Ausgabe). */
    public function text(mixed $row): string
    {
        $value = $this->value($row);
        $text = $this->format ? ($this->format)($value, $row) : $value;

        return is_bool($text) ? ($text ? '1' : '0') : (string) ($text ?? '');
    }

    /** Wert für data-sort, wenn er vom Text abweicht, sonst null. */
    public function sortValue(mixed $row): string|int|float|null
    {
        return $this->sort ? ($this->sort)($this->value($row), $row) : null;
    }

    /** Wert für data-filter: eigener Wert, bei Badges der Rohwert, sonst null (dann zählt der Text). */
    public function filterValue(mixed $row): ?string
    {
        if ($this->filter) {
            return (string) ($this->filter)($this->value($row), $row);
        }

        return $this->badge !== null ? (string) $this->value($row) : null;
    }

    public function hasBadge(): bool
    {
        return $this->badge !== null;
    }

    /** Ton des Badges für diese Zeile (neutral, info, success, warning, danger); Unbekanntes ergibt neutral. */
    public function badgeTone(mixed $row): string
    {
        $value = $this->value($row);
        $tone = $this->badge instanceof Closure ? ($this->badge)($value, $row) : ($this->badge[(string) $value] ?? null);

        return Props::tone($tone, 'neutral', ['neutral', 'info', 'success', 'warning', 'danger']);
    }

    /**
     * Alter Name für badgeTone() (gilt noch eine Minor-Version, Vertrag 4.4).
     *
     * @deprecated Use badgeTone() instead.
     */
    public function badgeVariant(mixed $row): string
    {
        return $this->badgeTone($row);
    }

    public function hasCell(): bool
    {
        return $this->cell !== null;
    }

    /** Eigene Zelle als HTML: HtmlString, View und Htmlable roh, alles andere maskiert. */
    public function cellHtml(mixed $row): HtmlString
    {
        $result = ($this->cell)($row);

        return $result instanceof Htmlable ? new HtmlString($result->toHtml()) : new HtmlString(e((string) $result));
    }

    /**
     * CSS-Klassen der Zellen: Ausrichtung und eigene Klassen. Der Zeilenname (rowHeader) wird kein Klassen-Zusatz mehr,
     * sondern ein <th scope="row"> (siehe data-table), den table.css hervorhebt.
     */
    public function cellClass(): string
    {
        return collect([
            $this->alignClass(),
            $this->class,
        ])->filter()->implode(' ');
    }

    /** CSS-Klassen der Kopfzelle: dieselbe Ausrichtung wie die Zellen. */
    public function headerClass(): string
    {
        return $this->alignClass() ?? '';
    }

    /** Klasse für die Ausrichtung: end = rechtsbündig mit gleich breiten Ziffern (table.css), center = mittig. */
    private function alignClass(): ?string
    {
        return match ($this->align) {
            'end' => 'milled-table__cell--end',
            'center' => 'milled-table__cell--center',
            default => null,
        };
    }
}
