<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\WhatsAppDeliveryFailed;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Customer;
use App\Services\Otp\OtpService;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class ClientAuthController extends Controller
{
    public function showPhoneLogin()
    {
        return view('auth.login-phone');
    }

    public function sendCode(Request $request, OtpService $otp)
    {
        $phone = PhoneNumber::normalize($request->input('phone'));

        if (! $phone) {
            return back()->withErrors(['phone' => 'Entrez un numéro malien valide (8 chiffres).'])->withInput();
        }

        // 1. Sécurité : On bloque si c'est un membre de l'équipe
        if (User::where('phone', $phone)->where('role', '!=', 'client')->exists()) {
            return back()->withErrors(['phone' => "Ce numéro est réservé à l'équipe."])->withInput();
        }

        // 2. On vérifie si le client existe déjà dans la base
        $customer = Customer::where('phone', $phone)->first();

        if (!$customer) {
            return back()->withErrors(['phone' => "Aucun compte client trouvé avec ce numéro. Veuillez passer en boutique pour créer votre fiche."])->withInput();
        }

        // 3. Si la fiche client existe mais n'a pas de compte User (ex: import Excel ou RDV public)
        // On lui crée son compte User automatiquement et on le lie.
        $user = User::where('phone', $phone)->first();
        if (!$user) {
            $user = User::create([
                'name' => $customer->first_name . ' ' . $customer->last_name,
                'phone' => $phone,
                'email' => $customer->email ?? $phone . '@optique.local',
                'password' => bcrypt(Str::random(16)),
                'role' => 'client'
            ]);
            $customer->update(['user_id' => $user->id]);
        }

        // 4. Code OTP : généré, hashé et envoyé par WhatsApp (voir OtpService)
        try {
            $code = $otp->send($phone);
        } catch (WhatsAppDeliveryFailed $e) {
            report($e); // visible dans les logs pour l'équipe ; le client voit un message simple

            return back()->withErrors([
                'phone' => "Nous n'avons pas pu vous envoyer le code par WhatsApp. Réessayez dans quelques minutes ou appelez le magasin.",
            ])->withInput();
        }

        Session::put('otp_phone', $phone);

        $redirect = redirect()->route('login.phone.verify');

        // En développement uniquement, on affiche le code à l'écran pour tester sans WhatsApp.
        return app()->environment('local') ? $redirect->with('otp_debug', $code) : $redirect;
    }

    public function showVerify()
    {
        if (!Session::has('otp_phone')) {
            return redirect()->route('login.phone')->withErrors(['phone' => 'Veuillez entrer votre numéro.']);
        }
        return view('auth.login-verify');
    }

    public function verifyCode(Request $request, OtpService $otp)
    {
        $request->validate(['code' => 'required|digits:6']);

        $phone = Session::get('otp_phone');
        if (! $phone) {
            return redirect()->route('login.phone')->withErrors(['phone' => 'Session expirée, veuillez recommencer.']);
        }

        if ($otp->verify($phone, (string) $request->input('code'))) {
            $user = User::where('phone', $phone)->where('role', 'client')->first();

            if ($user) {
                Auth::login($user);
                // Nouvel identifiant de session après connexion (protège contre la "fixation de session")
                $request->session()->regenerate();
                Session::forget('otp_phone');
                return redirect()->route('client.dashboard');
            }
        }

        return back()->withErrors(['code' => 'Code incorrect ou expiré. Après 5 erreurs, demandez un nouveau code.']);
    }
}
