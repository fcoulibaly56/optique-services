<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ClientLoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Connexion à l'espace client par téléphone + mot de passe.
 *
 * Les accès sont créés en boutique (Admin\CustomerAccessController) : pas d'inscription libre.
 * L'ancienne connexion par code WhatsApp (OtpService, WhatsAppSender) est conservée dans
 * le projet mais n'est plus branchée ici.
 */
class ClientAuthController extends Controller
{
    public function showPhoneLogin(): View
    {
        return view('auth.login-phone');
    }

    public function login(ClientLoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // Nouvel identifiant de session après connexion (protège contre la "fixation de session").
        $request->session()->regenerate();

        // Si le mot de passe est provisoire, EnsurePasswordChanged redirige vers le changement.
        return redirect()->intended(route('client.dashboard'));
    }
}
