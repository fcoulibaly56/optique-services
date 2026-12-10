@extends('layouts.public')

@section('title', 'Politique de confidentialité — Optique Services')
@section('description', 'Comment Optique Services collecte, utilise et protège vos données personnelles et vos ordonnances.')

@section('content')
@php($legal = config('shop.legal'))

<x-legal-page eyebrow="Vos données" title="Politique de confidentialité" updated="10 décembre 2026">
    <div>
        <p>{{ config('shop.name') }} attache une grande importance à la protection de vos données, en particulier de vos <strong>données de santé</strong> (ordonnances, mesures de correction). Cette page explique quelles données nous collectons, pourquoi, et quels sont vos droits, conformément à la loi malienne n°2013-015 du 21 mai 2013 relative à la protection des données à caractère personnel.</p>
    </div>

    <div>
        <h2>Responsable du traitement</h2>
        <p>{{ config('shop.name') }} — {{ $legal['company'] }}, {{ $legal['address'] }}. Contact : {{ $legal['email'] }}.</p>
    </div>

    <div>
        <h2>Données collectées et utilisation</h2>
        <ul>
            <li><strong>Prise de rendez-vous</strong> : nom, téléphone, e-mail (facultatif), motif, date souhaitée, monture choisie — pour organiser votre visite et vous recontacter.</li>
            <li><strong>Ordonnance</strong> (si vous la téléversez) : le fichier et les mesures qu’il contient — pour préparer vos verres. Ce sont des données de santé.</li>
            <li><strong>Compte client</strong> (créé en boutique à votre demande) : téléphone et mot de passe — pour vous identifier et suivre vos rendez-vous, commandes et messages. Le mot de passe est enregistré sous forme chiffrée irréversible : personne, pas même l’équipe, ne peut le lire.</li>
            <li><strong>Formulaire de contact et messagerie</strong> : le contenu de vos messages — pour vous répondre.</li>
            <li><strong>Commandes en boutique</strong> : montures, verres, montants, prise en charge assurance — pour la fabrication, la facturation et le suivi.</li>
        </ul>
        <p>Nous recueillons votre consentement au moment de l’envoi des formulaires. Nous ne vendons ni ne louons vos données, et nous ne les utilisons pas à des fins publicitaires.</p>
    </div>

    <div>
        <h2>Qui a accès à vos données ?</h2>
        <ul>
            <li>Uniquement l’équipe d’{{ config('shop.name') }} (opticiens et administrateurs), via un espace sécurisé.</li>
            <li>Notre hébergeur, qui stocke techniquement le site : {{ $legal['host'] }}.</li>
            <li>Votre assurance, uniquement si vous demandez une prise en charge.</li>
        </ul>
    </div>

    <div>
        <h2>Sécurité</h2>
        <p>Les ordonnances sont stockées dans un espace privé, inaccessible par lien direct : seule l’équipe connectée peut les consulter. Les connexions au site sont chiffrées (HTTPS) et les accès sont limités selon le rôle de chaque membre de l’équipe.</p>
    </div>

    <div>
        <h2>Durée de conservation</h2>
        <ul>
            <li>Ordonnances : {{ $legal['retention_prescriptions'] }}.</li>
            <li>Fiche client, rendez-vous et messages : {{ $legal['retention_customers'] }}.</li>
            <li>Factures et données comptables : durée imposée par la réglementation comptable.</li>
        </ul>
    </div>

    <div>
        <h2>Cookies</h2>
        <p>Le site n’utilise que les cookies techniques nécessaires à son fonctionnement (session et sécurité des formulaires). Il n’y a aucun cookie publicitaire ni de mesure d’audience. La carte Google Maps de la page Contact peut déposer des cookies de Google lorsqu’elle s’affiche.</p>
    </div>

    <div>
        <h2>Vos droits</h2>
        <p>Vous pouvez à tout moment demander l’accès à vos données, leur rectification, leur suppression ou vous opposer à leur traitement, en écrivant à {{ $legal['email'] }} ou en vous adressant directement en boutique. Si vous estimez que vos droits ne sont pas respectés, vous pouvez saisir l’Autorité de Protection des Données à caractère Personnel (APDP) du Mali.</p>
    </div>
</x-legal-page>
@endsection
