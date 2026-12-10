<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductionSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeders_refuse_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        // Appel direct : équivaut à "db:seed --force", qui saute la confirmation de Laravel.
        try {
            $this->app->make(\Database\Seeders\DatabaseSeeder::class)->setContainer($this->app)->__invoke();
            $this->fail('Le seeder aurait dû refuser de tourner en production.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('interdits en production', $e->getMessage());
        }

        $this->assertDatabaseMissing('users', ['email' => 'admin@optique.test']);
    }

    public function test_create_superadmin_command_creates_an_account_with_a_hashed_password(): void
    {
        $this->artisan('shop:create-superadmin')
            ->expectsQuestion('Nom complet', 'Fanta Coulibaly')
            ->expectsQuestion('E-mail de connexion', 'direction@optique-services.ml')
            ->expectsQuestion('Téléphone (8 chiffres)', '+223 76 88 27 12')
            ->expectsQuestion('Mot de passe (12 caractères minimum)', 'Lunettes2026Bamako')
            ->assertSuccessful();

        $user = User::where('email', 'direction@optique-services.ml')->firstOrFail();
        $this->assertSame('superadmin', $user->role);
        $this->assertSame('76882712', $user->phone);
        $this->assertTrue(Hash::check('Lunettes2026Bamako', $user->password));
    }

    public function test_create_superadmin_command_rejects_a_weak_password(): void
    {
        $this->artisan('shop:create-superadmin')
            ->expectsQuestion('Nom complet', 'Test')
            ->expectsQuestion('E-mail de connexion', 'test@optique-services.ml')
            ->expectsQuestion('Téléphone (8 chiffres)', '76882712')
            ->expectsQuestion('Mot de passe (12 caractères minimum)', 'password')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'test@optique-services.ml']);
    }
}
