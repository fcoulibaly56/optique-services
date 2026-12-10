<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * L'inscription libre est désactivée : sinon n'importe qui pourrait créer un compte
 * avec le numéro d'un autre client et voir ses ordonnances et commandes.
 * Les accès sont créés en boutique (voir Admin\CustomerAccessTest).
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_does_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_registration_form_cannot_be_submitted(): void
    {
        $this->post('/register', [
            'name' => 'Usurpateur',
            'phone' => '76123456',
            'password' => 'MotDePasse2026',
            'password_confirmation' => 'MotDePasse2026',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['phone' => '76123456']);
    }

    public function test_client_login_page_explains_how_to_get_an_access(): void
    {
        $this->get(route('login.phone'))
            ->assertOk()
            ->assertSee('en boutique')
            ->assertDontSee('Créer mon compte');
    }
}
