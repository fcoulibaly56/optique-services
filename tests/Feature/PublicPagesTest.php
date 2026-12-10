<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_footer_links_to_legal_pages(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('legal'), false)
            ->assertSee(route('privacy'), false);
    }

    public function test_legal_notice_shows_the_configured_company_details(): void
    {
        config(['shop.legal.rccm' => 'MA.BKO.2026.B.12345']);

        $this->get(route('legal'))
            ->assertOk()
            ->assertSee('Mentions légales')
            ->assertSee('MA.BKO.2026.B.12345');
    }

    public function test_privacy_policy_explains_health_data_and_rights(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee('données de santé')
            ->assertSee('APDP');
    }

    public function test_appointment_consent_links_to_privacy_policy(): void
    {
        $this->get(route('appointment.create'))
            ->assertOk()
            ->assertSee(route('privacy'), false);
    }

    public function test_unknown_page_shows_branded_404(): void
    {
        $this->get('/cette-page-n-existe-pas')
            ->assertNotFound()
            ->assertSee('Cette page n’existe pas')
            ->assertSee('Voir les montures');
    }
}
