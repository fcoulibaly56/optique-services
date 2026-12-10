<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Connexion client : téléphone + mot de passe, mot de passe provisoire à changer.
 */
class ClientPasswordLoginTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC_ERROR = 'Numéro ou mot de passe incorrect.';

    private function makeClient(array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'role'     => 'client',
            'phone'    => '76123456',
            'password' => 'MotDePasse2026',
        ], $attributes));
        $user->customer()->create(['first_name' => 'Awa', 'last_name' => 'Traoré', 'phone' => $user->phone]);

        return $user;
    }

    #[TestWith(['76123456'])]
    #[TestWith(['76 12 34 56'])]
    #[TestWith(['+223 76 12 34 56'])]
    #[TestWith(['0022376123456'])]
    public function test_client_logs_in_with_phone_in_any_common_format(string $typedPhone): void
    {
        $user = $this->makeClient();

        $this->post(route('login.phone.attempt'), ['phone' => $typedPhone, 'password' => 'MotDePasse2026'])
            ->assertRedirect(route('client.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_shows_a_generic_error(): void
    {
        $this->makeClient();

        $this->from(route('login.phone'))
            ->post(route('login.phone.attempt'), ['phone' => '76123456', 'password' => 'mauvais'])
            ->assertRedirect(route('login.phone'))
            ->assertSessionHasErrors(['phone' => self::GENERIC_ERROR]);

        $this->assertGuest();
    }

    public function test_unknown_phone_shows_the_same_generic_error(): void
    {
        $this->post(route('login.phone.attempt'), ['phone' => '76999999', 'password' => 'MotDePasse2026'])
            ->assertSessionHasErrors(['phone' => self::GENERIC_ERROR]);

        $this->assertGuest();
    }

    public function test_invalid_phone_format_is_rejected(): void
    {
        $this->post(route('login.phone.attempt'), ['phone' => '123', 'password' => 'MotDePasse2026'])
            ->assertSessionHasErrors(['phone' => 'Entrez un numéro malien valide (8 chiffres).']);
    }

    public function test_staff_member_cannot_log_in_through_the_client_form(): void
    {
        User::factory()->create(['role' => 'admin', 'phone' => '76123456', 'password' => 'MotDePasse2026']);

        $this->post(route('login.phone.attempt'), ['phone' => '76123456', 'password' => 'MotDePasse2026'])
            ->assertSessionHasErrors(['phone' => self::GENERIC_ERROR]);

        $this->assertGuest();
    }

    public function test_deactivated_client_cannot_log_in(): void
    {
        $this->makeClient(['is_active' => false]);

        $this->post(route('login.phone.attempt'), ['phone' => '76123456', 'password' => 'MotDePasse2026'])
            ->assertSessionHasErrors(['phone' => self::GENERIC_ERROR]);

        $this->assertGuest();
    }

    public function test_login_is_blocked_after_five_failed_attempts_even_with_the_right_password(): void
    {
        $this->makeClient();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.phone.attempt'), ['phone' => '76 12 34 56', 'password' => 'mauvais']);
        }

        $this->post(route('login.phone.attempt'), ['phone' => '76123456', 'password' => 'MotDePasse2026'])
            ->assertSessionHasErrors('phone');

        $this->assertStringContainsString('Trop de tentatives', session('errors')->first('phone'));
        $this->assertGuest();
    }

    public function test_client_with_a_temporary_password_must_choose_a_new_one_before_anything_else(): void
    {
        $user = $this->makeClient(['must_change_password' => true]);

        $this->post(route('login.phone.attempt'), ['phone' => '76123456', 'password' => 'MotDePasse2026']);

        foreach (['client.dashboard', 'client.orders.index', 'client.appointments.index', 'client.messages.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('client.password.edit'));
        }

        $this->get(route('client.password.edit'))->assertOk()->assertSee('Choisissez votre mot de passe');
        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_new_password_must_be_strong_and_different_from_the_temporary_one(): void
    {
        $user = $this->makeClient(['must_change_password' => true]);
        $this->actingAs($user);

        $this->put(route('client.password.update'), ['password' => 'court', 'password_confirmation' => 'court'])
            ->assertSessionHasErrors('password');

        $this->put(route('client.password.update'), ['password' => 'MotDePasse2026', 'password_confirmation' => 'MotDePasse2026'])
            ->assertSessionHasErrors(['password' => 'Choisissez un mot de passe différent du mot de passe provisoire.']);

        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_choosing_a_new_password_unlocks_the_client_area(): void
    {
        $user = $this->makeClient(['must_change_password' => true]);
        $this->actingAs($user);

        $this->put(route('client.password.update'), ['password' => 'NouveauSecret77', 'password_confirmation' => 'NouveauSecret77'])
            ->assertRedirect(route('client.dashboard'))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('NouveauSecret77', $user->password));
        $this->get(route('client.dashboard'))->assertOk();
    }

    public function test_voluntary_password_change_requires_the_current_password(): void
    {
        $user = $this->makeClient();
        $this->actingAs($user);

        $this->put(route('client.password.update'), [
            'current_password'      => 'mauvais',
            'password'              => 'NouveauSecret77',
            'password_confirmation' => 'NouveauSecret77',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('client.password.update'), [
            'current_password'      => 'MotDePasse2026',
            'password'              => 'NouveauSecret77',
            'password_confirmation' => 'NouveauSecret77',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('NouveauSecret77', $user->fresh()->password));
    }

    public function test_whatsapp_code_routes_are_no_longer_available(): void
    {
        $this->post('/login/verification', ['code' => '123456'])->assertNotFound();
    }
}
