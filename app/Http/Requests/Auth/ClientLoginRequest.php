<?php

namespace App\Http\Requests\Auth;

use App\Support\PhoneNumber;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Connexion client : téléphone (normalisé) + mot de passe, 5 essais avant blocage.
 */
class ClientLoginRequest extends FormRequest
{
    public const MAX_ATTEMPTS = 5;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'phone'    => ['required', 'string', 'max:30'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required'    => 'Entrez votre numéro de téléphone.',
            'password.required' => 'Entrez votre mot de passe.',
        ];
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $phone = $this->normalizedPhone();

        if (! $phone) {
            throw ValidationException::withMessages(['phone' => 'Entrez un numéro malien valide (8 chiffres).']);
        }

        $this->ensureIsNotRateLimited();

        // role=client : un membre de l'équipe ne peut pas passer par ce formulaire.
        // is_active=true : un compte désactivé est refusé avec le même message.
        $credentials = ['phone' => $phone, 'password' => $this->string('password')->value(), 'role' => 'client', 'is_active' => true];

        if (! Auth::attempt($credentials, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            // Message volontairement générique : on ne révèle pas si le numéro a un compte.
            throw ValidationException::withMessages(['phone' => 'Numéro ou mot de passe incorrect.']);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'phone' => "Trop de tentatives de connexion. Réessayez dans {$seconds} secondes.",
        ]);
    }

    /**
     * Clé construite sur le numéro NORMALISÉ : changer l'écriture (espaces, +223…) ne contourne pas le blocage.
     */
    private function throttleKey(): string
    {
        return 'client-login|' . $this->normalizedPhone() . '|' . $this->ip();
    }

    private function normalizedPhone(): ?string
    {
        return PhoneNumber::normalize($this->string('phone')->value());
    }
}
