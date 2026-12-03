<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gallery_items', function (Blueprint $table) {
            $table->foreignId('product_id')
                ->nullable()
                ->after('image_path')
                ->constrained('products')
                ->nullOnDelete(); // Si un produit est supprimé, la photo reste

            $table->boolean('is_featured')->default(false)->after('product_id');
        });
    }

    public function down(): void
    {
        Schema::table('gallery_items', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropColumn(['product_id', 'is_featured']);
        });
    }
};
