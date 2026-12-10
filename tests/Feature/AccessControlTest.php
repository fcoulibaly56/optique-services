<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Frontières d'accès : ordonnances (données de santé), back-office et espace client.
 */
class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function makeClient(string $phone): User
    {
        $user = User::factory()->create(['role' => 'client', 'phone' => $phone]);
        $user->customer()->create(['first_name' => 'Client', 'last_name' => $phone, 'phone' => $phone]);

        return $user;
    }

    private function makePrescriptionFile(Customer $customer): Prescription
    {
        Storage::fake('local');
        Storage::fake('public');
        Storage::disk('local')->put('prescriptions/ordo.pdf', '%PDF-1.4 fake');

        return Prescription::create([
            'customer_id'   => $customer->id,
            'file_key'      => 'prescriptions/ordo.pdf',
            'original_name' => 'ordo.pdf',
            'mime_type'     => 'application/pdf',
            'size'          => 13,
            'status'        => 'pending',
        ]);
    }

    public function test_guest_is_redirected_to_login_when_opening_a_prescription_file(): void
    {
        $prescription = $this->makePrescriptionFile($this->makeClient('76000001')->customer);

        $this->get(route('admin.prescriptions.file', $prescription))
            ->assertRedirect(route('login'));
    }

    public function test_client_cannot_open_a_prescription_file_even_their_own(): void
    {
        $client = $this->makeClient('76000001');
        $prescription = $this->makePrescriptionFile($client->customer);

        $this->actingAs($client)
            ->get(route('admin.prescriptions.file', $prescription))
            ->assertForbidden();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function staffRoles(): array
    {
        return [
            'opticien'   => ['opticien'],
            'admin'      => ['admin'],
            'superadmin' => ['superadmin'],
        ];
    }

    #[DataProvider('staffRoles')]
    public function test_staff_can_open_a_prescription_file_without_caching(string $role): void
    {
        $prescription = $this->makePrescriptionFile($this->makeClient('76000001')->customer);
        $staff = User::factory()->create(['role' => $role]);

        $response = $this->actingAs($staff)->get(route('admin.prescriptions.file', $prescription));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_deactivated_staff_is_logged_out_and_cannot_open_a_prescription_file(): void
    {
        $prescription = $this->makePrescriptionFile($this->makeClient('76000001')->customer);
        $staff = User::factory()->create(['role' => 'admin', 'is_active' => false]);

        $this->actingAs($staff)
            ->get(route('admin.prescriptions.file', $prescription))
            ->assertRedirect(route('login.team'));

        $this->assertGuest();
    }

    public function test_client_cannot_access_the_back_office(): void
    {
        $this->actingAs($this->makeClient('76000001'))
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_cannot_access_the_superadmin_area(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('superadmin.users.index'))
            ->assertForbidden();
    }

    public function test_client_cannot_view_another_clients_order(): void
    {
        $owner = $this->makeClient('76000001');
        $intruder = $this->makeClient('76000002');
        $order = Order::create([
            'customer_id' => $owner->customer->id,
            'reference'   => 'CMD-TEST01',
            'status'      => 'en_cours',
        ]);

        $this->actingAs($intruder)
            ->get(route('client.orders.show', $order))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('client.orders.show', $order))
            ->assertOk();
    }
}
