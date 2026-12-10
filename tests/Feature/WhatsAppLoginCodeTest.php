<?php

namespace Tests\Feature;

use App\Contracts\WhatsAppSender;
use App\Exceptions\WhatsAppDeliveryFailed;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppLoginCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Customer::create(['first_name' => 'Awa', 'last_name' => 'Traoré', 'phone' => '76123456']);
    }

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

        $this->post(route('login.phone.send'), ['phone' => '76 12 34 56'])
            ->assertRedirect(route('login.phone.verify'));

        Http::assertSent(function (Request $request): bool {
            $components = $request['template']['components'];

            return $request->url() === 'https://graph.facebook.com/v27.0/1234567890/messages'
                && $request->hasHeader('Authorization', 'Bearer jeton-de-test')
                && $request['to'] === '+22376123456'
                && $request['template']['name'] === 'code_connexion'
                && preg_match('/^\d{6}$/', $components[0]['parameters'][0]['text'])
                && $components[0]['parameters'][0]['text'] === $components[1]['parameters'][0]['text'];
        });
    }

    public function test_client_sees_a_friendly_error_when_whatsapp_refuses_the_message(): void
    {
        $this->useCloudDriver();
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'Template not approved']], 400)]);

        $this->from(route('login.phone'))
            ->post(route('login.phone.send'), ['phone' => '76123456'])
            ->assertRedirect(route('login.phone'))
            ->assertSessionHasErrors(['phone' => "Nous n'avons pas pu vous envoyer le code par WhatsApp. Réessayez dans quelques minutes ou appelez le magasin."]);

        $this->assertNull(cache('otp:76123456'), 'Un code non envoyé ne doit pas rester valide.');
    }

    public function test_log_driver_is_refused_in_production(): void
    {
        // Appel direct : en "production", Laravel réactive le CSRF et une requête POST de test serait refusée (419).
        // Le message d'erreur affiché au client est couvert par le test du refus de Meta ci-dessus.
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
