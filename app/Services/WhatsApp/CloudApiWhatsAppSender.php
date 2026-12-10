<?php

namespace App\Services\WhatsApp;

use App\Contracts\WhatsAppSender;
use App\Exceptions\WhatsAppDeliveryFailed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Envoi via l'API WhatsApp Cloud de Meta, avec un modèle d'AUTHENTIFICATION
 * (bouton « copier le code ») créé et approuvé dans le WhatsApp Manager.
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/authentication-templates/copy-code-button-authentication-templates
 */
class CloudApiWhatsAppSender implements WhatsAppSender
{
    public function __construct(
        private string $token,
        private string $phoneNumberId,
        private string $template,
        private string $language,
        private string $apiVersion,
        private string $countryCode,
    ) {
    }

    public function sendVerificationCode(string $phone, string $code): void
    {
        $url = "https://graph.facebook.com/{$this->apiVersion}/{$this->phoneNumberId}/messages";

        try {
            $response = Http::withToken($this->token)
                ->acceptJson()
                ->timeout(10)
                ->retry(2, 500, throw: false)
                ->post($url, $this->payload($phone, $code));
        } catch (ConnectionException $e) {
            throw new WhatsAppDeliveryFailed('API WhatsApp injoignable : ' . $e->getMessage(), previous: $e);
        }

        if ($response->failed()) {
            // Le message d'erreur de Meta ne contient pas le code : on peut le journaliser.
            throw new WhatsAppDeliveryFailed(sprintf(
                'Envoi WhatsApp refusé (HTTP %d) : %s',
                $response->status(),
                $response->json('error.message', 'réponse inattendue'),
            ));
        }
    }

    /**
     * Le code doit figurer deux fois : dans le corps du message et dans le bouton.
     *
     * @return array<string, mixed>
     */
    private function payload(string $phone, string $code): array
    {
        return [
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => '+' . $this->countryCode . $phone,
            'type'              => 'template',
            'template'          => [
                'name'       => $this->template,
                'language'   => ['code' => $this->language],
                'components' => [
                    [
                        'type'       => 'body',
                        'parameters' => [['type' => 'text', 'text' => $code]],
                    ],
                    [
                        'type'       => 'button',
                        'sub_type'   => 'url',
                        'index'      => '0',
                        'parameters' => [['type' => 'text', 'text' => $code]],
                    ],
                ],
            ],
        ];
    }
}
