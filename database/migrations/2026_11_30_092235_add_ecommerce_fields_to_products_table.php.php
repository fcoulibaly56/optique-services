<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'sku')) {
                $table->string('sku')->nullable()->after('reference_normalisee');
            }
            if (! Schema::hasColumn('products', 'color')) {
                $table->string('color')->nullable()->after('material');
            }
            if (! Schema::hasColumn('products', 'gender')) {
                $table->string('gender')->nullable()->after('color');
            }
            if (! Schema::hasColumn('products', 'compare_price')) {
                $table->decimal('compare_price', 10, 2)->nullable()->after('price');
            }
            if (! Schema::hasColumn('products', 'stock_alert_threshold')) {
                $table->unsignedInteger('stock_alert_threshold')->default(3)->after('stock');
            }
            if (! Schema::hasColumn('products', 'is_featured')) {
                $table->boolean('is_featured')->default(false)->after('is_available');
            }
            if (! Schema::hasColumn('products', 'published_at')) {
                $table->timestamp('published_at')->nullable()->after('is_featured');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'sku', 'color', 'gender', 'compare_price',
                'stock_alert_threshold', 'is_featured', 'published_at',
            ]);
        });
    }
};
