<?php

namespace App\Contracts;

/**
 * Envoi d'un message WhatsApp.
 *
 * Le reste de l'application ne dépend que de cette interface : on peut
 * changer de fournisseur (log en dev, API WhatsApp Cloud de Meta, Twilio...)
 * en modifiant une seule ligne dans AppServiceProvider.
 */
interface WhatsAppSender
{
    /**
     * @param  string  $phone  Numéro local à 8 chiffres
     * @param  string  $message Texte du message
     */
    public function send(string $phone, string $message): void;
}
