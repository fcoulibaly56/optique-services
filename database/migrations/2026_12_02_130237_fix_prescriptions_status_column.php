<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // On transforme la colonne status en string pour éviter les erreurs d'ENUM
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->string('status', 50)->default('pending')->change();
        });

        // Optionnel : On fait pareil pour les commandes au cas où
        Schema::table('orders', function (Blueprint $table) {
            $table->string('status', 50)->default('en_cours')->change();
        });
    }

    public function down(): void
    {
        // Pas besoin de revert, on garde en string pour toujours
    }
};
