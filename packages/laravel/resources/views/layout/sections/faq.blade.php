{{--
    Milled - FAQ (häufige Fragen als Accordion)

    Die Einträge nehmen dieselbe Form wie <milled:seo-schema type="faq"> (question/answer), so lassen sich sichtbarer Inhalt und
    strukturierte Daten aus einer Liste erzeugen. Die Kurzform q/a gilt weiter. Antworten werden maskiert; für Links oder Listen
    eine Illuminate\Support\HtmlString (oder ein anderes Htmlable) übergeben.
    Mit title, overline oder description wird die FAQ zur Seitensektion (<section class="milled-section"> mit Sektionskopf,
    DESIGN-GUIDELINES 8.6); die Attribute stehen dann an der Sektion.

    Props:
      items  Liste aus ['question' => Frage, 'answer' => Antwort] (Kurzform ['q' => …, 'a' => …])
      multiple  true = mehrere Antworten gleichzeitig offen
      overline     kleine Zeile über dem Sektionstitel (optional)
      title        Sektionstitel (optional)
      description  Text unter dem Sektionstitel (optional)
      level        Ebene des Sektionstitels 2-6 (Standard: 2)
      question-level  Ebene der Fragen 2-6 (Standard: eine unter dem Sektionstitel, ohne Titel 3)
--}}
@props(['items' => [], 'multiple' => false, 'overline' => null, 'title' => null, 'description' => null, 'level' => 2, 'questionLevel' => null])

@php
    $level = max(2, min(6, (int) $level));
    $hasHeader = filled($overline) || filled($title) || filled($description);
    $titleId = $hasHeader && filled($title) ? ($attributes->get('id') ?: \Milled\Milled::id('faq', $attributes)).'-title' : null;
    $questionLevel = filled($questionLevel) ? max(2, min(6, (int) $questionLevel)) : ($titleId ? min(6, $level + 1) : 3);
    $entries = [];
    foreach ((array) $items as $item) {
        $question = is_array($item) ? ($item['question'] ?? $item['q'] ?? null) : null;
        $answer = is_array($item) ? ($item['answer'] ?? $item['a'] ?? null) : null;
        if (filled($question)) {
            $entries[] = ['question' => $question, 'answer' => $answer];
        }
    }
@endphp

@if ($hasHeader)
<section {{ $attributes->class(['milled-section', 'milled-faq']) }} @if ($titleId) aria-labelledby="{{ $titleId }}" @endif>
    <div class="milled-section__header">
        @if (filled($overline))<p class="milled-section__overline">{{ $overline }}</p>@endif
        @if ($titleId)<h{{ $level }} id="{{ $titleId }}" class="milled-section__title">{{ $title }}</h{{ $level }}>@endif
        @if (filled($description))<p class="milled-section__description">{{ $description }}</p>@endif
    </div>
    <milled:accordion :multiple="$multiple" :level="$questionLevel">
        @foreach ($entries as $i => $entry)
            <milled:accordion-item :id="'faq-'.$i" :title="$entry['question']">{{ $entry['answer'] }}</milled:accordion-item>
        @endforeach
    </milled:accordion>
</section>
@else
<milled:accordion :multiple="$multiple" :level="$questionLevel" {{ $attributes }}>
    @foreach ($entries as $i => $entry)
        <milled:accordion-item :id="'faq-'.$i" :title="$entry['question']">{{ $entry['answer'] }}</milled:accordion-item>
    @endforeach
</milled:accordion>
@endif
