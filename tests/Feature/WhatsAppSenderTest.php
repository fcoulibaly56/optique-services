<?php

namespace Tests\Feature;

use App\Contracts\WhatsAppSender;
use App\Exceptions\WhatsAppDeliveryFailed;
use App\Services\Otp\OtpService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Le code WhatsApp n'est plus utilisé pour la connexion (pas de compte Meta),
 * mais il est conservé : ces tests garantissent qu'il reste fonctionnel si on le réactive.
 */
class WhatsAppSenderTest extends TestCase
{
    private function useCloudDriver(): void
    {
        config([
            'services.whatsapp.driver'          => 'cloud',
            'services.whatsapp.token'           => 'jeton-de-test',
            'services.whatsapp.phone_number_id' => '1234567890',
            'services.whatsapp.template'        => 'code_connexion',
        ]);
    }

    public function test_cloud_driver_sends_the_code_with_the_approved_template(): void
    {
        $this->useCloudDriver();
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);

        $this->app->make(WhatsAppSender::class)->sendVerificationCode('76123456', '482913');

        Http::assertSent(function (Request $request): bool {
            $components = $request['template']['components'];

            return $request->url() === 'https://graph.facebook.com/v27.0/1234567890/messages'
                && $request->hasHeader('Authorization', 'Bearer jeton-de-test')
                && $request['to'] === '+22376123456'
                && $request['template']['name'] === 'code_connexion'
                && $components[0]['parameters'][0]['text'] === '482913'
                && $components[1]['parameters'][0]['text'] === '482913';
        });
    }

    public function test_otp_code_is_invalidated_when_whatsapp_refuses_the_message(): void
    {
        $this->useCloudDriver();
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'Template not approved']], 400)]);

        try {
            $this->app->make(OtpService::class)->send('76123456');
            $this->fail('Une erreur d’envoi était attendue.');
        } catch (WhatsAppDeliveryFailed $e) {
            $this->assertStringContainsString('Template not approved', $e->getMessage());
        }

        $this->assertNull(cache('otp:76123456'), 'Un code non envoyé ne doit pas rester valide.');
    }

    public function test_log_driver_is_refused_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(WhatsAppDeliveryFailed::class);

        $this->app->make(WhatsAppSender::class)->sendVerificationCode('76123456', '123456');
    }

    public function test_cloud_driver_without_token_fails_loudly(): void
    {
        $this->useCloudDriver();
        config(['services.whatsapp.token' => null]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('token');

        $this->app->make(WhatsAppSender::class);
    }
}
