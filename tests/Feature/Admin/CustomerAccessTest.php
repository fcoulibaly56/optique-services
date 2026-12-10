<?php

namespace Tests\Feature\Admin;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Activation de l'espace client en boutique : mot de passe provisoire affiché une seule fois.
 */
class CustomerAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeCustomer(array $attributes = []): Customer
    {
        return Customer::create(array_merge([
            'first_name' => 'Awa',
            'last_name'  => 'Traoré',
            'phone'      => '76123456',
            'email'      => 'awa@example.com',
        ], $attributes));
    }

    private function staff(string $role = 'opticien'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function staffRoles(): array
    {
        return ['opticien' => ['opticien'], 'admin' => ['admin'], 'superadmin' => ['superadmin']];
    }

    #[DataProvider('staffRoles')]
    public function test_staff_creates_a_client_access_with_a_temporary_password(string $role): void
    {
        $customer = $this->makeCustomer();

        $response = $this->actingAs($this->staff($role))
            ->post(route('admin.customers.access', $customer))
            ->assertRedirect(route('admin.customers.show', $customer))
            ->assertSessionHas('temporary_password');

        $temporaryPassword = session('temporary_password');
        $user = $customer->fresh()->user;

        $this->assertNotNull($user);
        $this->assertSame('client', $user->role);
        $this->assertSame('76123456', $user->phone);
        $this->assertSame('awa@example.com', $user->email);
        $this->assertTrue($user->must_change_password);
        $this->assertGreaterThanOrEqual(10, strlen($temporaryPassword));
        $this->assertTrue(Hash::check($temporaryPassword, $user->password), 'Le mot de passe doit être stocké hashé et valide.');
        $this->assertNotSame($temporaryPassword, $user->getRawOriginal('password'));
    }

    public function test_temporary_password_is_displayed_only_once(): void
    {
        $customer = $this->makeCustomer();
        $staff = $this->staff();

        $this->actingAs($staff)->post(route('admin.customers.access', $customer));
        $temporaryPassword = session('temporary_password');

        $this->actingAs($staff)->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee($temporaryPassword);

        $this->actingAs($staff)->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertDontSee($temporaryPassword);
    }

    public function test_resetting_an_access_replaces_the_password_and_forces_a_new_change(): void
    {
        $customer = $this->makeCustomer();
        $user = User::factory()->create(['role' => 'client', 'phone' => '76123456', 'password' => 'AncienSecret77']);
        $customer->update(['user_id' => $user->id]);

        $this->actingAs($this->staff())->post(route('admin.customers.access', $customer));

        $user->refresh();
        $this->assertFalse(Hash::check('AncienSecret77', $user->password));
        $this->assertTrue(Hash::check(session('temporary_password'), $user->password));
        $this->assertTrue($user->must_change_password);
        $this->assertSame(1, User::where('phone', '76123456')->count());
    }

    public function test_access_is_linked_to_an_existing_unlinked_client_account_with_the_same_phone(): void
    {
        $customer = $this->makeCustomer();
        $orphan = User::factory()->create(['role' => 'client', 'phone' => '76123456']);

        $this->actingAs($this->staff())->post(route('admin.customers.access', $customer));

        $this->assertSame($orphan->id, $customer->fresh()->user_id);
        $this->assertSame(1, User::where('phone', '76123456')->count());
    }

    public function test_access_cannot_take_over_a_staff_account_with_the_same_phone(): void
    {
        $customer = $this->makeCustomer();
        $staffMember = User::factory()->create(['role' => 'admin', 'phone' => '76123456', 'password' => 'SecretEquipe77']);

        $this->actingAs($this->staff())
            ->post(route('admin.customers.access', $customer))
            ->assertSessionHas('error')
            ->assertSessionMissing('temporary_password');

        $staffMember->refresh();
        $this->assertSame('admin', $staffMember->role);
        $this->assertTrue(Hash::check('SecretEquipe77', $staffMember->password));
        $this->assertNull($customer->fresh()->user_id);
    }

    public function test_email_already_used_by_another_account_is_not_copied(): void
    {
        User::factory()->create(['email' => 'awa@example.com']);
        $customer = $this->makeCustomer();

        $this->actingAs($this->staff())->post(route('admin.customers.access', $customer))
            ->assertSessionHas('temporary_password');

        $this->assertNull($customer->fresh()->user->email);
    }

    public function test_client_cannot_create_accesses(): void
    {
        $customer = $this->makeCustomer();
        $client = User::factory()->create(['role' => 'client', 'phone' => '76000009']);

        $this->actingAs($client)
            ->post(route('admin.customers.access', $customer))
            ->assertForbidden();

        $this->assertNull($customer->fresh()->user_id);
    }

    public function test_customer_page_shows_the_access_button(): void
    {
        $customer = $this->makeCustomer();

        $this->actingAs($this->staff())->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Créer l’accès client')
            ->assertSee(route('admin.customers.access', $customer), false);
    }
}
