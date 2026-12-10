<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Prescription;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicAppointmentTest extends TestCase
{
    use RefreshDatabase;

    private function nextWeekday(): Carbon
    {
        // Un lundi à venir : jamais dimanche (fermé) ni samedi (créneaux réduits).
        return Carbon::now()->next(Carbon::MONDAY);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'motive'  => 'examen',
            'date'    => $this->nextWeekday()->toDateString(),
            'time'    => '10:00',
            'name'    => 'Moussa Keïta',
            'phone'   => '+223 76 12 34 56',
            'consent' => '1',
        ], $overrides);
    }

    public function test_public_booking_creates_appointment_with_en_attente_status(): void
    {
        $this->post(route('appointment.store'), $this->validPayload())
            ->assertRedirect(route('appointment.create'))
            ->assertSessionHasNoErrors();

        $appointment = Appointment::sole();

        // Régression : le statut du RDV doit être 'en_attente' (et non 'pending').
        $this->assertSame('en_attente', $appointment->status);
        // Le numéro est normalisé (8 chiffres, sans indicatif).
        $this->assertSame('76123456', $appointment->guest_phone);
    }

    public function test_uploaded_prescription_is_pending_and_stored_on_private_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->post(route('appointment.store'), $this->validPayload([
            'prescription' => UploadedFile::fake()->create('ordonnance.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasNoErrors();

        $prescription = Prescription::sole();

        $this->assertSame('pending', $prescription->status);
        $this->assertSame('en_attente', $prescription->appointment->status);
        Storage::disk('local')->assertExists($prescription->file_key);
        Storage::disk('public')->assertMissing($prescription->file_key);
    }

    public function test_invalid_phone_number_is_rejected(): void
    {
        $this->post(route('appointment.store'), $this->validPayload(['phone' => '123']))
            ->assertSessionHasErrors('phone');

        $this->assertSame(0, Appointment::count());
    }
}
