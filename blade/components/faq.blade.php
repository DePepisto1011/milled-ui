{{--
    Milled – FAQ (häufige Fragen als Accordion)

    Props:
      items  Liste aus ['q' => Frage, 'a' => Antwort]
      multiple  true = mehrere Antworten gleichzeitig offen
--}}
@props(['items' => [], 'multiple' => false])

<x-milled::accordion :multiple="$multiple" {{ $attributes }}>
    @foreach ($items as $i => $item)
        <x-milled::accordion-item :id="'faq-'.$i" :title="$item['q']">{{ $item['a'] }}</x-milled::accordion-item>
    @endforeach
</x-milled::accordion>
