<?php

namespace Tests\Feature;

use App\Models\Conversation;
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

    public function test_client_account_without_customer_profile_gets_one_created_on_first_visit(): void
    {
        // Ex. : compte "client" créé par le superadmin, sans fiche client.
        $user = User::factory()->create(['role' => 'client', 'name' => 'Ibrahim Diarra', 'phone' => '76000003']);

        $this->actingAs($user)->get(route('client.dashboard'))->assertOk();

        $this->assertDatabaseHas('customers', [
            'user_id'    => $user->id,
            'phone'      => '76000003',
            'first_name' => 'Ibrahim',
            'last_name'  => 'Diarra',
        ]);
    }

    public function test_client_account_is_linked_to_the_existing_customer_with_the_same_phone(): void
    {
        // Fiche créée en boutique (ou via un RDV public), compte créé ensuite séparément.
        $customer = Customer::create(['first_name' => 'Awa', 'last_name' => 'Traoré', 'phone' => '76000004']);
        $user = User::factory()->create(['role' => 'client', 'phone' => '76000004']);

        $this->actingAs($user)->get(route('client.dashboard'))->assertOk();

        $this->assertSame($user->id, $customer->fresh()->user_id);
        $this->assertSame(1, Customer::where('phone', '76000004')->count());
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

        // 404 et non 403 : l'intrus ne doit pas apprendre que la commande existe.
        $this->actingAs($intruder)
            ->get(route('client.orders.show', $order))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('client.orders.show', $order))
            ->assertOk();
    }

    public function test_client_cannot_read_or_reply_to_another_clients_conversation(): void
    {
        $owner = $this->makeClient('76000001');
        $intruder = $this->makeClient('76000002');
        $conversation = Conversation::create([
            'customer_id' => $owner->customer->id,
            'subject'     => 'Mes lunettes',
            'status'      => 'open',
        ]);

        $this->actingAs($intruder)
            ->get(route('client.messages.show', $conversation))
            ->assertNotFound();

        $this->actingAs($intruder)
            ->post(route('client.messages.reply', $conversation), ['body' => 'Message intrus'])
            ->assertNotFound();

        $this->assertDatabaseMissing('messages', ['body' => 'Message intrus']);

        $this->actingAs($owner)
            ->get(route('client.messages.show', $conversation))
            ->assertOk();
    }
}
