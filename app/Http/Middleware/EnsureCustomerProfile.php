<?php

namespace App\Http\Middleware;

use App\Models\Customer;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Garantit qu'un client connecté a toujours une fiche client (customers).
 *
 * Tout l'espace client lit Auth::user()->customer. Un compte "client" sans fiche
 * (par exemple créé par le superadmin) provoquait une erreur 500.
 * Ordre de recherche : fiche déjà liée → fiche libre avec le même téléphone → nouvelle fiche.
 */
class EnsureCustomerProfile
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->role === 'client' && ! $user->customer) {
            // La fiche client exige un téléphone : sans lui, on ne peut rien rattacher.
            if (blank($user->phone)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login.phone')
                    ->withErrors(['phone' => 'Votre compte est incomplet. Contactez le magasin pour le rattacher à votre fiche client.']);
            }

            $customer = $user->phone
                ? Customer::where('phone', $user->phone)->whereNull('user_id')->first()
                : null;

            if ($customer) {
                $customer->update(['user_id' => $user->id]);
            } else {
                [$firstName, $lastName] = array_pad(explode(' ', trim((string) $user->name), 2), 2, '');

                $user->customer()->create([
                    'first_name' => $firstName,
                    'last_name'  => $lastName,
                    'phone'      => $user->phone,
                    'email'      => str_ends_with((string) $user->email, '@optique.local') ? null : $user->email,
                ]);
            }

            $user->load('customer');
        }

        return $next($request);
    }
}
