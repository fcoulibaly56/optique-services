<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use App\Models\Product;
use App\Models\Customer;
use App\Models\User;
use App\Models\Appointment;
use App\Models\Prescription;
use App\Models\Order;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class ShopDataSeeder extends Seeder
{
    public function run(): void
    {
        // Données fictives et mots de passe "password" : jamais en production.
        if (app()->isProduction()) {
            throw new \RuntimeException('ShopDataSeeder est réservé au développement.');
        }

        // --- 1. Création des comptes (Admin / SuperAdmin / Clients) ---
        User::firstOrCreate(
            ['email' => 'admin@optique.test'],
            ['name' => 'Admin Équipe', 'password' => bcrypt('password'), 'role' => 'admin', 'phone' => '70000001']
        );
        User::firstOrCreate(
            ['email' => 'superadmin@optique.test'],
            ['name' => 'Super Admin', 'password' => bcrypt('password'), 'role' => 'superadmin', 'phone' => '70000002']
        );

        $clientUser = User::firstOrCreate(
            ['email' => 'client@test.com'],
            ['name' => 'Client Test', 'password' => bcrypt('password'), 'role' => 'client', 'phone' => '76000001']
        );
        $customer = Customer::firstOrCreate(
            ['phone' => '76000001'],
            ['user_id' => $clientUser->id, 'first_name' => 'Ramatou', 'last_name' => 'Sidibé', 'email' => 'client@test.com', 'address' => 'Bamako']
        );

        // --- 2. Catégories ---
        $catHomme = Category::firstOrCreate(['slug' => 'homme'], ['name' => 'Homme', 'type' => 'frame', 'show_in_admin' => true]);
        $catFemme = Category::firstOrCreate(['slug' => 'femme'], ['name' => 'Femme', 'type' => 'frame', 'show_in_admin' => true]);
        $catSolaire = Category::firstOrCreate(['slug' => 'solaire'], ['name' => 'Solaire', 'type' => 'sunglasses', 'show_in_admin' => true]);

        // --- 3. Produits (Avec images générées) ---
        // On crée une petite image générique pour les tests si elle n'existe pas
        $dummyImagePath = 'products/dummy-frame.jpg';
        if (!Storage::disk('public')->exists($dummyImagePath)) {
            Storage::disk('public')->put($dummyImagePath, file_get_contents('https://images.unsplash.com/photo-1572635196237-14b3f281503f?w=600&h=400&fit=crop'));
        }

        $p1 = Product::create([
            'category_id' => $catHomme->id, 'name' => 'Monture Titanium Noire',
            'slug' => 'monture-titanium-noire-' . Str::random(4), 'reference' => 'TR30_6003_S4-17_C2',
            'reference_normalisee' => 'TR306003S417C2', 'price' => 70000, 'price_mode' => 'fixed',
            'stock' => 5, 'is_visible' => true, 'image_path' => $dummyImagePath,
        ]);

        $p2 = Product::create([
            'category_id' => $catFemme->id, 'name' => 'Monture Acétate Écaille',
            'slug' => 'monture-acetate-ecaille-' . Str::random(4), 'reference' => 'AC55_8821_S2-14_C1',
            'reference_normalisee' => 'AC558821S214C1', 'price' => 45000, 'price_mode' => 'fixed',
            'stock' => 3, 'is_visible' => true, 'image_path' => $dummyImagePath,
        ]);

        $p3 = Product::create([
            'category_id' => $catSolaire->id, 'name' => 'Lunettes Solaires Ray-Ban',
            'slug' => 'lunettes-solaires-rayban-' . Str::random(4), 'reference' => 'RB2140_5001',
            'reference_normalisee' => 'RB21405001', 'price' => 85000, 'price_mode' => 'fixed',
            'stock' => 0, 'is_visible' => true, 'image_path' => $dummyImagePath, // En rupture
        ]);

        // --- 4. Ordonnances de test (Fichier PDF générique) ---
        $dummyPdfPath = 'prescriptions/dummy-ordonnance.pdf';
        if (!Storage::disk('public')->exists($dummyPdfPath)) {
            // On génère un faux PDF basique
            $pdfContent = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R >>\nendobj\n4 0 obj\n<< /Length 44 >>\nstream\nBT /F1 24 Tf 100 700 Td (Ordonnance de test) Tj ET\nendstream\nendobj\nxref\n0 5\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000212 00000 n \ntrailer\n<< /Size 5 /Root 1 0 R >>\nstartxref\n306\n%%EOF";
            Storage::disk('public')->put($dummyPdfPath, $pdfContent);
        }
                // 1. Assurances
        $insurances = [
            'AFG Assurances',
            'Sabuyuman',
            'Sunu',
            'Assurance LAFIA',
            'ASCOMA',
            'Aliance salam'
        ];

        foreach ($insurances as $name) {
            \App\Models\Insurance::firstOrCreate(
                ['name' => $name],
                ['coverage_percentage' => 0]
            );
        }

        // --- 5. Rendez-vous et Ordonnances ---
        // RDV 1 : Avec Monture, Sans Ordonnance
        Appointment::create([
            'reference' => 'RDV-TEST01', 'customer_id' => $customer->id, 'product_id' => $p1->id,
            'motive' => 'frame_try_on', 'requested_at' => Carbon::now()->addDays(1)->setHour(10),
            'status' => 'en_attente', 'guest_name' => 'Ramatou Sidibé', 'guest_phone' => '76000001',
        ]);

        // RDV 2 : Sans Monture, Avec Ordonnance (Uploadée)
        $presc = Prescription::create([
            'customer_id' => $customer->id, 'file_key' => $dummyPdfPath, 'original_name' => 'ordonnance_scan.pdf',
            'mime_type' => 'application/pdf', 'size' => 1024, 'status' => 'pending',
        ]);
        Appointment::create([
            'reference' => 'RDV-TEST02', 'customer_id' => $customer->id,
            'motive' => 'eye_exam', 'requested_at' => Carbon::now()->addDays(2)->setHour(14),
            'status' => 'en_attente', 'guest_name' => 'Ramatou Sidibé', 'guest_phone' => '76000001',
        ])->prescription()->save($presc); // On lie l'ordonnance au RDV

        // RDV 3 : Avec Monture ET Ordonnance
        $presc2 = Prescription::create([
            'customer_id' => $customer->id, 'file_key' => $dummyPdfPath, 'original_name' => 'ordonnance_2.pdf',
            'mime_type' => 'application/pdf', 'size' => 2048, 'status' => 'pending',
        ]);
        Appointment::create([
            'reference' => 'RDV-TEST03', 'customer_id' => $customer->id, 'product_id' => $p2->id,
            'motive' => 'frame_try_on', 'requested_at' => Carbon::now()->addDays(3)->setHour(11),
            'status' => 'en_attente', 'guest_name' => 'Ramatou Sidibé', 'guest_phone' => '76000001',
        ])->prescription()->save($presc2);

        // --- 6. Commandes de test (Avec les bons statuts) ---
        Order::create([
            'customer_id' => $customer->id, 'reference' => 'CMD-TEST01', 'status' => 'en_cours',
            'total_amount' => 70000, 'remaining_amount' => 20000, 'deposit_amount' => 50000,
            'created_by' => 1,
        ]);
        Order::create([
            'customer_id' => $customer->id, 'reference' => 'CMD-TEST02', 'status' => 'livraison_en_cours',
            'total_amount' => 45000, 'remaining_amount' => 0, 'deposit_amount' => 45000,
            'created_by' => 1,
        ]);
        Order::create([
            'customer_id' => $customer->id, 'reference' => 'CMD-TEST03', 'status' => 'livre_paye',
            'total_amount' => 85000, 'remaining_amount' => 0, 'deposit_amount' => 85000,
            'created_by' => 1,
        ]);
    }
}
