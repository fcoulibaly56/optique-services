<?php

namespace App\Services\Otp;

use App\Contracts\WhatsAppSender;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Codes de connexion à usage unique (OTP).
 *
 * - code généré avec random_int() (générateur cryptographique, contrairement à rand())
 * - seul le hash du code est conservé (comme un mot de passe)
 * - le code expire au bout de TTL_MINUTES
 * - au-delà de MAX_ATTEMPTS erreurs, le code est détruit : il faut en redemander un
 */
class OtpService
{
    public const TTL_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;

    public function __construct(private WhatsAppSender $sender) {}

    /** Génère, mémorise et envoie un code. Retourne le code en clair (utile en dev uniquement). */
    public function send(string $phone): string
    {
        $code = (string) random_int(100000, 999999);

        $expiresAt = now()->addMinutes(self::TTL_MINUTES);

        Cache::put($this->key($phone), [
            'hash'       => Hash::make($code),
            'attempts'   => 0,
            'expires_at' => $expiresAt->getTimestamp(),
        ], $expiresAt);

        try {
            $this->sender->sendVerificationCode($phone, $code);
        } catch (\App\Exceptions\WhatsAppDeliveryFailed $e) {
            // Code jamais reçu : on ne garde pas un code valide inutilement.
            Cache::forget($this->key($phone));

            throw $e;
        }

        return $code;
    }

    /** Vérifie le code. En cas de succès, le code est consommé (inutilisable une 2e fois). */
    public function verify(string $phone, string $code): bool
    {
        $key = $this->key($phone);
        $entry = Cache::get($key);

        if (! $entry) {
            return false; // expiré ou jamais demandé
        }

        if (Hash::check($code, $entry['hash'])) {
            Cache::forget($key);
            return true;
        }

        $entry['attempts']++;
        if ($entry['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($key);
        } else {
            // On garde l'expiration d'origine : une erreur ne prolonge pas la validité du code.
            Cache::put($key, $entry, now()->setTimestamp($entry['expires_at']));
        }

        return false;
    }

    private function key(string $phone): string
    {
        return 'otp:' . $phone;
    }
}
