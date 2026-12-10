<?php

namespace App\Services\WhatsApp;

use App\Contracts\WhatsAppSender;
use App\Exceptions\WhatsAppDeliveryFailed;
use Illuminate\Support\Facades\Log;

/**
 * Implémentation de développement : n'envoie rien, écrit dans storage/logs/laravel.log.
 *
 * Refuse de fonctionner en production : le client ne recevrait jamais son code,
 * et des codes valides se retrouveraient en clair dans les logs.
 */
class LogWhatsAppSender implements WhatsAppSender
{
    public function sendVerificationCode(string $phone, string $code): void
    {
        if (app()->isProduction()) {
            throw new WhatsAppDeliveryFailed('WHATSAPP_DRIVER=log est interdit en production : configurez WHATSAPP_DRIVER=cloud.');
        }

        Log::info("[WhatsApp simulé] → {$phone} : votre code de connexion Optique Services est {$code}");
    }
}
