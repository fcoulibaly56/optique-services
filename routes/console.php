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
