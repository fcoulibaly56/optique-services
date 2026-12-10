<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Changement de mot de passe du client :
 * - obligatoire après un mot de passe provisoire (must_change_password) ;
 * - volontaire ensuite, en confirmant l'ancien mot de passe.
 */
class PasswordController extends Controller
{
    public function edit(Request $request): View
    {
        return view('client.password', ['forced' => (bool) $request->user()->must_change_password]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $forced = (bool) $user->must_change_password;

        $rules = [
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];

        // Changement volontaire : on vérifie l'ancien mot de passe (téléphone laissé déverrouillé, etc.).
        // Changement forcé : le client vient de taper le mot de passe provisoire, inutile de le redemander.
        if (! $forced) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        $request->validate($rules, [
            'password.required'                 => 'Choisissez un mot de passe.',
            'password.confirmed'                => 'Les deux mots de passe ne correspondent pas.',
            'password.min'                      => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.letters'                  => 'Le mot de passe doit contenir au moins une lettre.',
            'password.numbers'                  => 'Le mot de passe doit contenir au moins un chiffre.',
            'current_password.required'         => 'Entrez votre mot de passe actuel.',
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
        ]);

        if (Hash::check($request->input('password'), $user->password)) {
            throw ValidationException::withMessages([
                'password' => $forced
                    ? 'Choisissez un mot de passe différent du mot de passe provisoire.'
                    : 'Choisissez un mot de passe différent de l’actuel.',
            ]);
        }

        $user->forceFill([
            'password'             => Hash::make($request->input('password')),
            'must_change_password' => false,
        ])->save();

        // Nouvel identifiant de session : une session volée avant le changement ne sert plus.
        $request->session()->regenerate();

        return redirect()->route('client.dashboard')->with('success', 'Votre mot de passe a bien été enregistré.');
    }
}
