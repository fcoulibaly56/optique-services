<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            if (! Schema::hasColumn('prescriptions', 'appointment_id')) {
                $table->foreignId('appointment_id')->nullable()->after('customer_id')
                    ->constrained('appointments')->nullOnDelete();
            }
            if (! Schema::hasColumn('prescriptions', 'refused_by')) {
                $table->foreignId('refused_by')->nullable()->after('validated_at')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('prescriptions', 'refused_at')) {
                $table->timestamp('refused_at')->nullable()->after('refused_by');
            }
            if (! Schema::hasColumn('prescriptions', 'refusal_reason')) {
                $table->string('refusal_reason')->nullable()->after('refused_at');
            }
        });

        Schema::table('appointments', function (Blueprint $table) {
            if (! Schema::hasColumn('appointments', 'frame_name')) {
                $table->string('frame_name')->nullable()->after('product_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropForeign(['appointment_id']);
            $table->dropForeign(['refused_by']);
            $table->dropColumn(['appointment_id', 'refused_by', 'refused_at', 'refusal_reason']);
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('frame_name');
        });
    }
};
