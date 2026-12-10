<?php

namespace App\Services\WhatsApp;

use App\Contracts\WhatsAppSender;
use Illuminate\Support\Facades\Log;

/**
 * Implémentation de développement : n'envoie rien, écrit dans storage/logs/laravel.log.
 * À remplacer par une vraie implémentation (API WhatsApp Cloud) avant la mise en ligne.
 */
class LogWhatsAppSender implements WhatsAppSender
{
    public function send(string $phone, string $message): void
    {
        Log::info('[WhatsApp simulé] → ' . $phone . ' : ' . $message);
    }
}
