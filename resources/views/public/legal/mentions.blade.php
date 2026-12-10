@extends('layouts.public')

@section('title', 'Mentions légales — Optique Services')
@section('description', 'Mentions légales du site Optique Services, opticien à ACI 2000, Bamako.')

@section('content')
@php($legal = config('shop.legal'))

<x-legal-page eyebrow="Informations légales" title="Mentions légales" updated="10 décembre 2026">
    <div>
        <h2>Éditeur du site</h2>
        <ul>
            <li><strong>{{ config('shop.name') }}</strong> — {{ $legal['company'] }}</li>
            <li>Adresse : {{ $legal['address'] }}</li>
            <li>RCCM : {{ $legal['rccm'] }} — NIF : {{ $legal['nif'] }}</li>
            <li>Téléphone : @foreach(config('shop.phones') as $phone)<a href="tel:{{ $phone['tel'] }}">{{ $phone['display'] }}</a>@if(! $loop->last) / @endif @endforeach</li>
            <li>E-mail : {{ $legal['email'] }}</li>
            <li>Responsable de la publication : {{ $legal['director'] }}</li>
        </ul>
    </div>

    <div>
        <h2>Hébergement</h2>
        <p>{{ $legal['host'] }}</p>
    </div>

    <div>
        <h2>Propriété intellectuelle</h2>
        <p>Les textes, photos, logos et éléments graphiques de ce site appartiennent à {{ config('shop.name') }} ou sont utilisés avec l’autorisation de leurs auteurs. Toute reproduction sans accord écrit préalable est interdite. Les marques de montures citées appartiennent à leurs propriétaires respectifs.</p>
    </div>

    <div>
        <h2>Informations sur les produits</h2>
        <p>Les montures présentées sur le site le sont à titre indicatif : la disponibilité et les prix sont confirmés en boutique. Le site ne permet pas d’acheter en ligne ; il sert à découvrir notre collection et à prendre rendez-vous.</p>
    </div>

    <div>
        <h2>Données personnelles</h2>
        <p>Le traitement de vos données (rendez-vous, ordonnances, compte client) est décrit dans notre <a href="{{ route('privacy') }}">politique de confidentialité</a>.</p>
    </div>
</x-legal-page>
@endsection
