{{--
    Milled – Chat List View (Liste von Chat-Verläufen)

    Was: Zeilen für frühere Unterhaltungen, z. B. in einer Seitenleiste oder einem Auswahldialog.
    Warum: Der gewählte Verlauf ist markiert (aria-current). Die kompakte Variante blendet die Vorschau aus und passt in schmale Leisten.

    Props:
      label    Zugänglicher Name der Liste (Standard: „Letzte Chats“)
      compact  true = dichtere Zeilen ohne Vorschau
    Slots:
      default  die <milled:chat-list-item>-Zeilen
--}}
@props(['label' => null, 'compact' => false])

<ul {{ $attributes->class(['milled-chat-list', 'milled-chat-list--compact' => \Milled\Props::bool($compact)]) }} aria-label="{{ $label ?? __('milled::milled.ai.threads') }}">
    {{ $slot }}
</ul>
