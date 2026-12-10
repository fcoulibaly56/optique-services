<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Déplace les ordonnances stockées sur le disque public vers le disque privé,
 * et corrige l'ancien statut "en_attente" en "pending".
 * À lancer une fois : php artisan prescriptions:make-private
 */
Artisan::command('prescriptions:make-private', function () {
    $moved = 0;

    \App\Models\Prescription::where('file_key', 'like', 'prescriptions/%')->each(function ($p) use (&$moved) {
        $public = \Illuminate\Support\Facades\Storage::disk('public');
        $private = \Illuminate\Support\Facades\Storage::disk('local');

        if ($public->exists($p->file_key) && ! $private->exists($p->file_key)) {
            $private->put($p->file_key, $public->get($p->file_key));
            $public->delete($p->file_key);
            $moved++;
        }
    });

    $fixed = \App\Models\Prescription::where('status', 'en_attente')->update(['status' => 'pending']);

    $this->info("{$moved} fichier(s) déplacé(s) vers le disque privé, {$fixed} statut(s) corrigé(s).");
})->purpose('Rendre privées les ordonnances déjà téléversées');

/*
 * Crée le premier compte superadmin en production (les seeders de démo y sont bloqués).
 * Usage : php artisan shop:create-superadmin
 */
Artisan::command('shop:create-superadmin', function () {
    $name = $this->ask('Nom complet');
    $email = $this->ask('E-mail de connexion');
    $phone = \App\Support\PhoneNumber::normalize($this->ask('Téléphone (8 chiffres)'));
    $password = $this->secret('Mot de passe (12 caractères minimum)');

    $validator = \Illuminate\Support\Facades\Validator::make(
        ['name' => $name, 'email' => $email, 'phone' => $phone, 'password' => $password],
        [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'unique:users,email'],
            'phone'    => ['required', 'unique:users,phone'],
            'password' => ['required', \Illuminate\Validation\Rules\Password::min(12)->letters()->numbers()],
        ],
        ['phone.required' => 'Numéro malien invalide (8 chiffres attendus).'],
    );

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    \App\Models\User::create([
        'name'     => $name,
        'email'    => $email,
        'phone'    => $phone,
        'password' => \Illuminate\Support\Facades\Hash::make($password),
        'role'     => 'superadmin',
    ]);

    $this->info("Compte superadmin créé pour {$email}. Connexion : /login/admin");

    return 0;
})->purpose('Créer un compte superadmin (premier lancement en production)');
