<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Activation (ou réinitialisation) de l'espace client, faite en boutique par l'équipe.
 *
 * Génère un mot de passe provisoire, affiché UNE seule fois à l'équipe (donnée flash de session),
 * à remettre au client. Le client doit le changer à sa première connexion.
 */
class CustomerAccessController extends Controller
{
    /** Sans 0/O, 1/l/I : lisible à voix haute et sur papier, sans confusion. */
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';

    private const LENGTH = 10;

    public function __invoke(Customer $customer): RedirectResponse
    {
        // Le compte à utiliser : celui déjà lié, sinon un compte existant avec le même numéro.
        $user = $customer->user ?? User::where('phone', $customer->phone)->first();

        // Jamais de prise de contrôle d'un compte de l'équipe qui aurait le même numéro.
        if ($user && $user->role !== 'client') {
            return redirect()->route('admin.customers.show', $customer)->with(
                'error',
                "Ce numéro appartient à un compte de l'équipe : impossible de créer un accès client avec. Corrigez le téléphone de la fiche."
            );
        }

        $temporaryPassword = $this->generateTemporaryPassword();

        DB::transaction(function () use ($customer, $user, $temporaryPassword) {
            $user ??= new User(['role' => 'client']);
            $user->role = 'client';

            $user->fill([
                'name'  => trim($customer->first_name . ' ' . $customer->last_name),
                'phone' => $customer->phone,
            ]);

            if (! $user->exists) {
                $user->email = $this->availableEmail($customer->email);
            }

            $user->forceFill([
                'password'             => Hash::make($temporaryPassword),
                'must_change_password' => true,
            ])->save();

            if ($customer->user_id !== $user->id) {
                $customer->update(['user_id' => $user->id]);
            }
        });

        // Donnée "flash" : affichée sur la prochaine page seulement, puis effacée de la session.
        return redirect()->route('admin.customers.show', $customer)->with('temporary_password', $temporaryPassword);
    }

    private function generateTemporaryPassword(): string
    {
        $password = '';
        $max = strlen(self::ALPHABET) - 1;

        for ($i = 0; $i < self::LENGTH; $i++) {
            $password .= self::ALPHABET[random_int(0, $max)]; // random_int : générateur cryptographique
        }

        return $password;
    }

    /**
     * Copie l'e-mail de la fiche seulement s'il est réel et libre (la colonne users.email est unique).
     */
    private function availableEmail(?string $email): ?string
    {
        if (blank($email) || str_ends_with($email, '@optique.local')) {
            return null;
        }

        return User::where('email', $email)->exists() ? null : $email;
    }
}
