{{--
    Milled – Kontaktformular

    Enthält das CSRF-Token. Der Prop heißt messages und nicht errors, weil Laravel die Variable $errors in jeder View selbst belegt.

    Props:
      action  Ziel des Formulars
      method  POST (Standard)
      submit  Beschriftung des Knopfes
      messages  Fehlermeldungen als Array Feldname => Meldung (z. B. $errors->toArray())
--}}
@props(['action' => '#', 'method' => 'POST', 'submit' => 'Nachricht senden', 'messages' => []])

@php
    $first = fn (string $field) => is_array($messages[$field] ?? null) ? ($messages[$field][0] ?? null) : ($messages[$field] ?? null);
@endphp

<form action="{{ $action }}" method="{{ strtoupper($method) === 'GET' ? 'GET' : 'POST' }}" {{ $attributes->class('grid gap-4') }}>
    @csrf
    <div class="grid gap-4 sm:grid-cols-2">
        <x-milled::field label="Name" for="milled-contact-name" :error="$first('name')"><x-milled::input id="milled-contact-name" name="name" :invalid="(bool) $first('name')" required /></x-milled::field>
        <x-milled::field label="E-Mail" for="milled-contact-email" :error="$first('email')"><x-milled::input id="milled-contact-email" type="email" name="email" :invalid="(bool) $first('email')" required /></x-milled::field>
    </div>
    <x-milled::field label="Betreff" for="milled-contact-subject" :error="$first('subject')"><x-milled::input id="milled-contact-subject" name="subject" :invalid="(bool) $first('subject')" /></x-milled::field>
    <x-milled::field label="Nachricht" for="milled-contact-message" :error="$first('message')"><x-milled::textarea id="milled-contact-message" name="message" :invalid="(bool) $first('message')" required></x-milled::textarea></x-milled::field>
    <div><x-milled::button type="submit">{{ $submit }}</x-milled::button></div>
</form>
