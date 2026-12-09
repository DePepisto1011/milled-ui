{{--
    Milled – Tabelle mit Sortierung und Suche

    Aufbau:
      <x-milled::table :searchable="true">
          <x-slot:head>
              <tr><x-milled::th sortable>Name</x-milled::th><x-milled::th>Rolle</x-milled::th></tr>
          </x-slot:head>
          <x-milled::tr><x-milled::td>Anna</x-milled::td><x-milled::td>Admin</x-milled::td></x-milled::tr>
      </x-milled::table>

    Sortieren und Filtern passieren im Browser auf den gelieferten Zeilen. Für große Datenmengen
    (Seitenweise Laden, Sortieren in der Datenbank) bitte serverseitig lösen (z. B. mit Livewire).

    Props:
      searchable   true = Suchfeld über der Tabelle
      placeholder  Platzhalter des Suchfelds
      empty        Text, wenn keine Zeile zum Suchbegriff passt
      caption      Beschriftung der Tabelle für Screenreader (nicht sichtbar)

    Slots:
      head  Kopfzeile (tr mit th)
      default  Zeilen (tr)
--}}
@props(['searchable' => false, 'placeholder' => 'Suchen …', 'empty' => 'Keine Einträge gefunden.', 'caption' => null])

<div x-data="milledTable" class="milled-table-wrap">
    @if ($searchable)
        <div class="milled-table-toolbar">
            <div class="w-full max-w-xs">
                <x-milled::input type="search" size="sm" placeholder="{{ $placeholder }}" aria-label="Tabelle durchsuchen" x-model="query" x-on:input="filter()" />
            </div>
            <span class="font-milled-mono text-xs text-milled-muted" aria-live="polite"><span x-text="visible"></span> Einträge</span>
        </div>
    @endif
    <table {{ $attributes->class('milled-table') }}>
        @if ($caption)<caption class="milled-sr-only">{{ $caption }}</caption>@endif
        <thead>{{ $head }}</thead>
        <tbody x-ref="body">{{ $slot }}</tbody>
    </table>
    <p x-show="visible === 0" x-cloak class="milled-table__empty">{{ $empty }}</p>
</div>
