{{--
    Milled – Kontaktformular

    Enthält das CSRF-Token. Der Prop heißt messages und nicht errors, weil Laravel die Variable $errors in jeder View selbst belegt.

    Props:
      action  Ziel des Formulars
      method  POST (Standard)
      submit  Beschriftung des Knopfes
      messages  Fehlermeldungen als Array Feldname => Meldung (z. B. $errors->toArray())
--}}
@props(['action' => '#', 'method' => 'POST', 'submit' => __('milled::milled.contact.submit'), 'messages' => []])

@php
    $first = fn (string $field) => is_array($messages[$field] ?? null) ? ($messages[$field][0] ?? null) : ($messages[$field] ?? null);
@endphp

<form action="{{ $action }}" method="{{ strtoupper($method) === 'GET' ? 'GET' : 'POST' }}" {{ $attributes->class('grid gap-4') }}>
    @csrf
    <div class="grid gap-4 sm:grid-cols-2">
        <milled:field :label="__('milled::milled.contact.name')" for="milled-contact-name" :error="$first('name')"><milled:input id="milled-contact-name" name="name" :invalid="(bool) $first('name')" required /></milled:field>
        <milled:field :label="__('milled::milled.common.email')" for="milled-contact-email" :error="$first('email')"><milled:input id="milled-contact-email" type="email" name="email" :invalid="(bool) $first('email')" required /></milled:field>
    </div>
    <milled:field :label="__('milled::milled.contact.subject')" for="milled-contact-subject" :error="$first('subject')"><milled:input id="milled-contact-subject" name="subject" :invalid="(bool) $first('subject')" /></milled:field>
    <milled:field :label="__('milled::milled.contact.message')" for="milled-contact-message" :error="$first('message')"><milled:textarea id="milled-contact-message" name="message" :invalid="(bool) $first('message')" required></milled:textarea></milled:field>
    <div><milled:button type="submit">{{ $submit }}</milled:button></div>
</form>
