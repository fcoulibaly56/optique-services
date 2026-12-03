<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Ajout des colonnes optiques manquantes dans prescriptions
        Schema::table('prescriptions', function (Blueprint $table) {
            if (! Schema::hasColumn('prescriptions', 'prescription_date')) {
                $table->date('prescription_date')->nullable()->after('notes');
                $table->string('doctor_name')->nullable()->after('notes');
                $table->string('od_sph')->nullable();
                $table->string('od_cyl')->nullable();
                $table->string('od_axis')->nullable();
                $table->string('od_add')->nullable();
                $table->string('od_eip')->nullable(); // EIP
                $table->string('od_ii')->nullable();  // II
                $table->string('og_sph')->nullable();
                $table->string('og_cyl')->nullable();
                $table->string('og_axis')->nullable();
                $table->string('og_add')->nullable();
                $table->string('og_eip')->nullable();
                $table->string('og_ii')->nullable();
                $table->string('lens_type')->nullable();
            }
        });

        // 2. Renommage de is_pec en is_pfc dans orders
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'is_pec') && ! Schema::hasColumn('orders', 'is_pfc')) {
                $table->renameColumn('is_pec', 'is_pfc');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'is_pfc')) {
                $table->renameColumn('is_pfc', 'is_pec');
            }
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropColumn([
                'prescription_date', 'doctor_name',
                'od_sph', 'od_cyl', 'od_axis', 'od_add', 'od_eip', 'od_ii',
                'og_sph', 'og_cyl', 'og_axis', 'og_add', 'og_eip', 'og_ii',
                'lens_type'
            ]);
        });
    }
};
