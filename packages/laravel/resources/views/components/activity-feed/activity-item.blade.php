{{--
    Milled - Eintrag im Aktivitäts-Feed

    Props:
      icon      Name eines Icons (Standard: bell)
      time      Zeitangabe, z. B. "vor 5 Min."
      datetime  maschinenlesbarer Zeitpunkt zur Zeitangabe, z. B. "2026-12-22T09:30" (macht die Zeit zu einem <time>)
    Slots:
      default  Der Text des Ereignisses
--}}
@props(['icon' => 'bell', 'time' => null, 'datetime' => null])

<li {{ $attributes->class('milled-feed__item') }}>
    <span class="milled-feed__icon"><milled:icon :name="$icon" /></span>
    <div>
        <div class="milled-feed__title">{{ $slot }}</div>
        @if ($time)<time class="milled-feed__time" @if ($datetime) datetime="{{ $datetime }}" @endif>{{ $time }}</time>@endif
    </div>
</li>
