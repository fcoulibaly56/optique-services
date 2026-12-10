<?php

namespace App\Contracts;

/**
 * Envoi des codes de connexion par WhatsApp.
 *
 * Le reste de l'application ne dépend que de cette interface : le fournisseur
 * (log en dev, API WhatsApp Cloud de Meta…) se choisit avec WHATSAPP_DRIVER.
 *
 * La méthode reçoit le CODE et non un texte libre : WhatsApp impose un modèle
 * (template) approuvé pour écrire à un client qui ne nous a pas écrit dans les
 * dernières 24 h. Chaque implémentation met donc le code en forme à sa façon.
 */
interface WhatsAppSender
{
    /**
     * @param  string  $phone  Numéro malien local à 8 chiffres (déjà normalisé)
     * @param  string  $code  Code à usage unique
     *
     * @throws \App\Exceptions\WhatsAppDeliveryFailed si le message n'a pas pu être envoyé
     */
    public function sendVerificationCode(string $phone, string $code): void;
}
