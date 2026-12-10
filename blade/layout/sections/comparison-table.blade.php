{{--
    Milled – Vergleichstabelle

    Props:
      plans  Spaltenüberschriften, z. B. ['Starter', 'Pro', 'Team']
      rows   Zeilen: ['Funktion', true, true, '5 GB'] – true = Haken, false = Strich, sonst Text
--}}
@props(['plans' => [], 'rows' => []])

<div {{ $attributes->class('milled-compare') }}>
    <table>
        <thead>
            <tr>
                <th scope="col"><span class="milled-sr-only">Funktion</span></th>
                @foreach ($plans as $plan)<th scope="col">{{ $plan }}</th>@endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <th scope="row" class="font-normal">{{ $row[0] }}</th>
                    @foreach (array_slice($row, 1) as $cell)
                        <td>
                            @if ($cell === true)
                                <x-milled::icon name="check" class="milled-compare__yes" /><span class="milled-sr-only">Ja</span>
                            @elseif ($cell === false)
                                <x-milled::icon name="minus" class="milled-compare__no" /><span class="milled-sr-only">Nein</span>
                            @else
                                {{ $cell }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
