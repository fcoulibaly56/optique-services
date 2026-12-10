<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ClientAuthController;
use Illuminate\Support\Facades\Route;

// --- ROUTES PUBLIQUES (Visiteurs non connectés) ---
Route::middleware('guest')->group(function () {

    // 1. Connexion classique (Email / Mot de passe) - Utilisée par l'Admin
 // Redirection automatique vers le login téléphone
    Route::get('login', function () {
        return redirect()->route('login.phone');
    })->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    // 2. Connexion Client : téléphone + mot de passe.
    //    Deux protections : 5 essais par numéro (ClientLoginRequest) + 10 requêtes/minute par IP (throttle).
    //    (L'ancienne connexion par code WhatsApp n'est plus branchée : voir OtpService.)
    Route::get('login/telephone', [ClientAuthController::class, 'showPhoneLogin'])->name('login.phone');
    Route::post('login/telephone', [ClientAuthController::class, 'login'])->name('login.phone.attempt')->middleware('throttle:10,1');

    // 3. Connexions spécifiques (Admin / Équipe)
    Route::get('login/equipe', [AuthenticatedSessionController::class, 'createTeam'])->name('login.team');
    Route::get('login/admin', [AuthenticatedSessionController::class, 'createAdmin'])->name('login.admin');

    // 4. Pas d'inscription libre : les accès clients sont créés en boutique
    //    (fiche client → « Créer / réinitialiser l'accès »), pour éviter qu'on usurpe le numéro d'un client.

    // 5. Mot de passe oublié
    Route::get('forgot-password', [\App\Http\Controllers\Auth\PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [\App\Http\Controllers\Auth\PasswordResetLinkController::class, 'store'])->name('password.email')->middleware('throttle:5,1');

    // 6. Nouveau mot de passe (lien reçu par e-mail). Le nom 'password.reset' est
    //    celui qu'utilise la notification ResetPassword de Laravel pour construire le lien.
    Route::get('reset-password/{token}', [\App\Http\Controllers\Auth\NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [\App\Http\Controllers\Auth\NewPasswordController::class, 'store'])->name('password.store')->middleware('throttle:5,1');
});

// --- ROUTES PROTÉGÉES (Utilisateurs connectés) ---
Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
