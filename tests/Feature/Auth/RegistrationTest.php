<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertOk();
    }

    public function test_new_clients_can_register_with_a_phone_number(): void
    {
        $response = $this->post('/register', [
            'name' => 'Awa Traoré',
            'phone' => '76123456',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('client.dashboard', absolute: false));

        // Le compte et la fiche client sont créés ensemble.
        $user = User::where('phone', '76123456')->firstOrFail();
        $this->assertSame('client', $user->role);
        $this->assertDatabaseHas('customers', [
            'user_id' => $user->id,
            'first_name' => 'Awa',
            'last_name' => 'Traoré',
        ]);
    }
}
