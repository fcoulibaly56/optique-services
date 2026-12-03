<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('category')->latest();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $normalized = preg_replace('/[^A-Z0-9]/', '', strtoupper($search));
            $query->where(function ($q) use ($normalized, $search) {
                $q->where('reference_normalisee', 'like', "%{$normalized}%")
                  ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->input('category'));
        }

        if ($request->filled('stock')) {
            match ($request->input('stock')) {
                'out' => $query->where('stock', '<=', 0),
                'low' => $query->whereBetween('stock', [1, 5]),
                'in'  => $query->where('stock', '>', 5),
                default => null,
            };
        }

        $products = $query->paginate(15)->withQueryString();
        $categories = Category::forAdmin()->orderBy('position')->orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Category::forAdmin()->orderBy('position')->orderBy('name')->get();
        return view('admin.products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validateProduct($request);

        $product = Product::create([
            'name'           => $data['name'],
            'reference'      => $data['reference'] ?? null,
            'slug'           => Str::slug($data['name']) . '-' . Str::random(4),
            'category_id'    => $data['category_id'],
            'brand'          => $data['brand'] ?? null,
            'material'       => $data['material'] ?? null,
            'size'           => $data['size'] ?? null,
            'description'    => $data['description'] ?? null,
            'image_path'     => $data['image_path'] ?? null,
            'price'          => $data['price'] ?? 0,
            'price_mode'     => $data['price_mode'] ?? 'fixed',
            'stock'          => $data['stock'] ?? 0,
            'is_visible'     => false,
            'is_available'   => true,
        ]);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'product' => [
                    'id'        => $product->id,
                    'name'      => $product->name . ($product->reference ? ' (' . $product->reference . ')' : ''),
                    'reference' => $product->reference,
                ],
            ]);
        }

        return redirect()->route('admin.products.index')->with('success', 'Produit créé.');
    }

    public function edit(Product $product)
    {
        $categories = Category::forAdmin()->orderBy('position')->orderBy('name')->get();
        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validateProduct($request, $product->id);

        $product->update([
            'name'         => $data['name'],
            'reference'    => $data['reference'] ?? null,
            'category_id'  => $data['category_id'],
            'brand'        => $data['brand'] ?? null,
            'material'     => $data['material'] ?? null,
            'size'         => $data['size'] ?? null,
            'description'  => $data['description'] ?? null,
            'image_path'   => $data['image_path'] ?? null,
            'price'        => $data['price'] ?? 0,
            'price_mode'   => $data['price_mode'] ?? 'fixed',
            'stock'        => $data['stock'] ?? 0,
            'is_visible'   => $request->boolean('is_visible'),
            'is_available' => $request->boolean('is_available'),
        ]);

        return redirect()->route('admin.products.index')->with('success', 'Produit mis à jour.');
    }

    public function destroy(Product $product)
    {
        $product->delete(); // SoftDeletes
        return redirect()->route('admin.products.index')->with('success', 'Produit archivé. Il reste visible dans l\'historique des commandes.');
    }

    public function toggleVisibility(Product $product)
    {
        $product->update(['is_visible' => ! $product->is_visible]);
        return back()->with('success', $product->is_visible ? 'Produit publié.' : 'Produit masqué.');
    }

    public function toggleAvailability(Product $product)
    {
        $product->update(['is_available' => ! $product->is_available]);
        return back()->with('success', $product->is_available ? 'Produit marqué disponible.' : 'Produit marqué indisponible.');
    }

    public function searchApi(Request $request)
    {
        $search = $request->input('q');
        if (empty($search)) return response()->json([]);

        $normalized = preg_replace('/[^A-Z0-9]/', '', strtoupper($search));

        $products = Product::where(function ($query) use ($normalized, $search) {
                $query->where('reference_normalisee', 'like', "%{$normalized}%")
                      ->orWhere('name', 'like', "%{$search}%");
            })
            ->orderByRaw('CASE WHEN stock > 0 THEN 0 ELSE 1 END') // En stock d'abord
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'reference', 'price', 'stock', 'is_available']);

        return response()->json($products);
    }

    private function validateProduct(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'reference'   => ['nullable', 'string', 'max:255', Rule::unique('products', 'reference')->ignore($ignoreId)],
            'category_id' => ['required', 'exists:categories,id'],
            'brand'       => ['nullable', 'string', 'max:255'],
            'material'    => ['nullable', 'string', 'max:255'],
            'size'        => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price_mode'  => ['required', Rule::in(['fixed', 'from', 'on_request'])],
            'price'       => ['nullable', 'numeric', 'min:0'],
            'stock'       => ['nullable', 'integer', 'min:0'],
        ], [
            'name.required'        => 'Le nom est obligatoire.',
            'category_id.required' => 'La catégorie est obligatoire.',
            'reference.unique'     => 'Cette référence existe déjà.',
            'price_mode.required'  => 'Choisissez un mode de prix.',
        ]);

        if (in_array($data['price_mode'], ['fixed', 'from']) && empty($data['price'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'price' => 'Le prix est requis pour ce mode.',
            ]);
        }

        return $data;
    }
}
