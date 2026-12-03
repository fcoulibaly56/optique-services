<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'name', 'reference', 'reference_normalisee', 'slug',
        'description', 'image_path', 'brand', 'material', 'size', 'price',
        'price_mode', 'stock', 'is_visible', 'is_available',
        'sku', 'color', 'gender', 'compare_price', 'stock_alert_threshold',
        'is_featured', 'published_at',
    ];

    protected $casts = [
        'price'                 => 'decimal:2',
        'compare_price'         => 'decimal:2',
        'is_visible'            => 'bool',
        'is_available'          => 'bool',
        'is_featured'           => 'bool',
        'stock_alert_threshold' => 'int',
        'published_at'          => 'datetime',
    ];

    // ---------------------------------------------------------
    // RELATIONS
    // ---------------------------------------------------------
    public function category() { return $this->belongsTo(Category::class); }
    public function variants() { return $this->hasMany(ProductVariant::class); }
    public function galleryItems() { return $this->hasMany(GalleryItem::class); }

    public function scopePubliclyVisible($query)
    {
        return $query->where('is_visible', true);
    }

    // ---------------------------------------------------------
    // GESTION DE L'IMAGE (Priorité 1: Produit, Priorité 2: Galerie)
    // ---------------------------------------------------------
    public function getImageUrlAttribute(): ?string
    {
        // 1. Si le produit a une image directe
        if ($this->image_path) {
            if (Str::startsWith($this->image_path, ['http://', 'https://'])) {
                return $this->image_path;
            }
            if (is_file(public_path($this->image_path))) {
                return asset($this->image_path);
            }
            return asset('storage/' . ltrim($this->image_path, '/'));
        }

        // 2. Sinon, on cherche une image dans la galerie liée
        $galleryItem = $this->galleryItems()->where('is_visible', true)->first();
        if ($galleryItem) {
            return $galleryItem->image_url;
        }

        return null;
    }

    // ---------------------------------------------------------
    // GESTION DU STOCK (C'est ce qui manquait !)
    // ---------------------------------------------------------
    public function isOutOfStock(): bool
    {
        return $this->stock <= 0;
    }

    public function isLowStock(): bool
    {
        $threshold = $this->stock_alert_threshold ?? 3;
        return $this->stock > 0 && $this->stock <= $threshold;
    }

    public function getStockStatusAttribute(): string
    {
        if ($this->isOutOfStock()) return 'out_of_stock';
        if ($this->isLowStock()) return 'low_stock';
        return 'in_stock';
    }

    // ---------------------------------------------------------
    // NORMALISATION DE LA RÉFÉRENCE
    // ---------------------------------------------------------
    public static function normaliser(string $ref): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($ref));
    }

    protected static function booted()
    {
        static::saving(function (Product $product) {
            $product->reference_normalisee = $product->reference
                ? self::normaliser($product->reference)
                : null;
        });
    }
}
