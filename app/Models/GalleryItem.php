<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GalleryItem extends Model
{
    protected $fillable = [
        'name',
        'note',
        'image_path',
        'is_visible',
        'position',
        'product_id', // NOUVEAU
        'is_featured' // NOUVEAU
    ];

    protected $casts = [
        'is_visible' => 'bool',
        'is_featured' => 'bool',
    ];

    // Relations
    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }

    // NOUVELLE RELATION : Le produit réel lié à cette photo
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeVisible($query)
    {
        return $query->where('is_visible', true);
    }

    public function getImageUrlAttribute(): string
    {
        return asset('storage/' . $this->image_path);
    }
}
