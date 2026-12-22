{{--
    Milled - Kontaktformular

    Enthält das CSRF-Token. Der Prop heißt messages und nicht errors, weil Laravel die Variable $errors in jeder View selbst belegt.
    Die Felder tragen autocomplete (Name, E-Mail) und eine Pflicht-Markierung; ihre IDs beginnen mit der ID des Formulars,
    damit zwei Formulare auf einer Seite sich nicht in die Quere kommen.

    Props:
      action  Ziel des Formulars
      method  POST (Standard)
      submit  Beschriftung des Knopfes
      messages  Fehlermeldungen als Array Feldname => Meldung (z. B. $errors->toArray())
      id      ID des Formulars und Präfix der Feld-IDs (Standard: automatisch, stabil)
--}}
@props(['action' => '#', 'method' => 'POST', 'submit' => __('milled::milled.contact.submit'), 'messages' => [], 'id' => null])

@php
    $first = fn (string $field) => is_array($messages[$field] ?? null) ? ($messages[$field][0] ?? null) : ($messages[$field] ?? null);
    // Feld-IDs je Formular (Audit C2-78): aus der ID des Formulars, sonst stabil gezählt
    $formId = \Milled\Milled::id('contact', $attributes, $id);
    $fieldId = fn (string $field) => $formId.'-'.$field;
@endphp

<form id="{{ $formId }}" action="{{ $action }}" method="{{ strtoupper($method) === 'GET' ? 'GET' : 'POST' }}" {{ $attributes->except(['id'])->class('milled-contact-form') }}>
    @csrf
    <div class="milled-contact-form__row">
        <milled:field :label="__('milled::milled.contact.name')" :for="$fieldId('name')" :error="$first('name')" :required="true"><milled:input :id="$fieldId('name')" name="name" autocomplete="name" :invalid="(bool) $first('name')" required /></milled:field>
        <milled:field :label="__('milled::milled.common.email')" :for="$fieldId('email')" :error="$first('email')" :required="true"><milled:input :id="$fieldId('email')" type="email" name="email" autocomplete="email" :invalid="(bool) $first('email')" required /></milled:field>
    </div>
    <milled:field :label="__('milled::milled.contact.subject')" :for="$fieldId('subject')" :error="$first('subject')"><milled:input :id="$fieldId('subject')" name="subject" :invalid="(bool) $first('subject')" /></milled:field>
    <milled:field :label="__('milled::milled.contact.message')" :for="$fieldId('message')" :error="$first('message')" :required="true"><milled:textarea :id="$fieldId('message')" name="message" :invalid="(bool) $first('message')" required></milled:textarea></milled:field>
    <div><milled:button type="submit">{{ $submit }}</milled:button></div>
</form>
