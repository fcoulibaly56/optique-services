@extends('layouts.client')
@section('content')
<div class="max-w-md mx-auto">
    @if($forced)
        <h1 class="text-2xl font-serif font-bold text-gray-800">Choisissez votre mot de passe</h1>
        <p class="mt-2 text-sm text-gray-600">
            Bienvenue ! Le mot de passe remis en boutique est provisoire.
            Choisissez maintenant le vôtre : vous l’utiliserez avec votre numéro de téléphone pour vous connecter.
        </p>
    @else
        <h1 class="text-2xl font-serif font-bold text-gray-800">Changer mon mot de passe</h1>
    @endif

    @if ($errors->any())
        <div class="mt-5 p-4 bg-red-50 border border-red-200 rounded-lg text-red-600 text-sm">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('client.password.update') }}" class="mt-6 bg-white rounded-xl shadow-sm border border-gray-200 p-5 space-y-4">
        @csrf
        @method('PUT')

        @unless($forced)
            <div>
                <label for="current_password" class="block text-sm text-gray-600 mb-1">Mot de passe actuel</label>
                <input id="current_password" type="password" name="current_password" required autocomplete="current-password" class="w-full rounded-md border-gray-300 text-sm">
            </div>
        @endunless

        <div>
            <label for="password" class="block text-sm text-gray-600 mb-1">Nouveau mot de passe</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" class="w-full rounded-md border-gray-300 text-sm">
            <p class="mt-1 text-xs text-gray-500">Au moins 8 caractères, avec des lettres et des chiffres.</p>
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm text-gray-600 mb-1">Confirmer le nouveau mot de passe</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="w-full rounded-md border-gray-300 text-sm">
        </div>

        <button type="submit" class="w-full bg-[#A33B36] hover:bg-[#8C312C] text-white font-semibold py-2.5 rounded-md text-sm">
            Enregistrer mon mot de passe
        </button>
    </form>
</div>
@endsection
