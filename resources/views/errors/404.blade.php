@extends('errors.layout')

@section('code', '404')
@section('title', 'Page introuvable')
@section('heading', 'Cette page n’existe pas (ou plus).')
@section('message', 'Le lien est peut-être ancien, ou l’adresse contient une faute de frappe. Nos montures et nos services vous attendent sur l’accueil.')
@section('secondary')<a class="secondary" href="/montures">Voir les montures</a>@endsection
