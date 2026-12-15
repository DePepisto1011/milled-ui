{{--
    Milled – FAQ (häufige Fragen als Accordion)

    Props:
      items  Liste aus ['q' => Frage, 'a' => Antwort]
      multiple  true = mehrere Antworten gleichzeitig offen
--}}
@props(['items' => [], 'multiple' => false])

<milled:accordion :multiple="$multiple" {{ $attributes }}>
    @foreach ($items as $i => $item)
        <milled:accordion-item :id="'faq-'.$i" :title="$item['q']">{{ $item['a'] }}</milled:accordion-item>
    @endforeach
</milled:accordion>
