<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            // Ajout des colonnes manquantes pour les yeux (OD et OG)
            if (!Schema::hasColumn('prescriptions', 'od_eip')) {
                $table->string('od_eip', 20)->nullable()->after('od_add');
            }
            if (!Schema::hasColumn('prescriptions', 'od_ii')) {
                $table->string('od_ii', 20)->nullable()->after('od_eip');
            }
            if (!Schema::hasColumn('prescriptions', 'og_eip')) {
                $table->string('og_eip', 20)->nullable()->after('og_add');
            }
            if (!Schema::hasColumn('prescriptions', 'og_ii')) {
                $table->string('og_ii', 20)->nullable()->after('og_eip');
            }
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropColumn(['od_eip', 'od_ii', 'og_eip', 'og_ii']);
        });
    }
};
