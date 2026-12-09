{{--
    Milled – Gruppe in der Command-Palette

    Props:
      label  Überschrift der Gruppe
    Slots:
      default  Einträge (command-item)
--}}
@props(['label' => null])

<div data-milled-command-group role="group" @if ($label) aria-label="{{ $label }}" @endif {{ $attributes }}>
    @if ($label)
        <div class="milled-menu-label" aria-hidden="true">{{ $label }}</div>
    @endif
    {{ $slot }}
</div>
