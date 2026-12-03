<?php

namespace App\Support;

use App\Models\GalleryItem;
use App\Models\Product;

class PublicGallery
{
    public static function get(): array
    {
        // 1. Photos de la vitrine
        $galleryItems = GalleryItem::visible()
            ->with(['categories', 'product'])
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $items = $galleryItems->map(function (GalleryItem $item) {
            $product = $item->product;

            return [
                'id'          => $item->id,
                'name'        => $product ? $product->name : $item->name,
                'image'       => basename($item->image_path),
                'url'         => $item->image_url,
                'note'        => $product ? $product->description : $item->note,
                'audiences'   => $item->categories->pluck('slug')->all(),
                'types'       => [],
                'styles'      => [],
                'product_id'  => $product?->id,
                'reference'   => $product?->reference,
                'price'       => $product?->price,
                'price_mode'  => $product?->price_mode,
                'stock'       => $product?->stock,
                'stock_status'=> $product?->stock_status ?? 'not_linked',
            ];
        })->all();

        // 2. Produits de l'inventaire (UNIQUEMENT CEUX AVEC UNE IMAGE)
        $linkedProductIds = $galleryItems->pluck('product_id')->filter()->all();

        $inventoryProducts = Product::publiclyVisible()
            ->whereNotNull('image_path') // <--- LA CONDITION ICI
            ->where('image_path', '!=', '')
            ->whereNotIn('id', $linkedProductIds)
            ->orderBy('name')
            ->get()
            ->map(function (Product $product) {
                return [
                    'id'          => 'prod_' . $product->id,
                    'name'        => $product->name,
                    'image'       => basename($product->image_path),
                    'url'         => $product->image_url,
                    'note'        => $product->description,
                    'audiences'   => [],
                    'types'       => [],
                    'styles'      => [],
                    'product_id'  => $product->id,
                    'reference'   => $product->reference,
                    'price'       => $product->price,
                    'price_mode'  => $product->price_mode,
                    'stock'       => $product->stock,
                    'stock_status'=> $product->stock_status,
                ];
            })->all();

        $allItems = array_merge($items, $inventoryProducts);

        // 3. Filtres
        $usedCategories = $galleryItems
            ->flatMap(fn (GalleryItem $item) => $item->categories)
            ->unique('id')
            ->sortBy([['position', 'asc'], ['name', 'asc']])
            ->values();

        $filters = [['key' => 'all', 'label' => 'Toutes']];
        foreach ($usedCategories as $category) {
            $filters[] = ['key' => $category->slug, 'label' => $category->name];
        }

        return [
            'items'   => $allItems,
            'filters' => $filters,
            'labels'  => array_column($filters, 'label', 'key'),
        ];
    }
}
