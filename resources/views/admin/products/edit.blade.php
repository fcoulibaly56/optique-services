@extends('layouts.admin')
@section('title', 'Modifier ' . $product->name . ' — Optique Services')

@section('content')
<div class="min-h-screen bg-[#F9F8F6] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
    <div class="mx-auto max-w-3xl">
        <header class="mb-6">
            <a href="{{ route('admin.products.index') }}" class="text-xs font-semibold text-gray-500 hover:text-[#A33B36]">← Retour aux produits</a>
            <h1 class="mt-2 font-serif text-2xl font-bold text-gray-900 sm:text-3xl">Modifier le produit</h1>
            <p class="mt-1 text-sm text-gray-500">
                Référence <span class="font-mono font-bold text-[#A33B36]">{{ $product->reference ?? '—' }}</span>
            </p>
        </header>

        <form action="{{ route('admin.products.update', $product) }}" method="POST" class="space-y-5 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            @csrf @method('PUT')

            <div>
                <label for="name" class="mb-1 block text-sm font-semibold text-gray-700">Nom du produit *</label>
                <input type="text" name="name" id="name" value="{{ old('name', $product->name) }}" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#A33B36]">
                @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="reference" class="mb-1 block text-sm font-semibold text-gray-700">Référence</label>
                    <input type="text" name="reference" id="reference" value="{{ old('reference', $product->reference) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm font-mono focus:border-[#A33B36]">
                    @error('reference')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="category_id" class="mb-1 block text-sm font-semibold text-gray-700">Catégorie *</label>
                    <select name="category_id" id="category_id" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#A33B36]">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('category_id', $product->category_id) == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="brand" class="mb-1 block text-sm font-semibold text-gray-700">Marque</label>
                    <input type="text" name="brand" id="brand" value="{{ old('brand', $product->brand) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="material" class="mb-1 block text-sm font-semibold text-gray-700">Matériau</label>
                    <input type="text" name="material" id="material" value="{{ old('material', $product->material) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="size" class="mb-1 block text-sm font-semibold text-gray-700">Taille</label>
                    <input type="text" name="size" id="size" value="{{ old('size', $product->size) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label for="description" class="mb-1 block text-sm font-semibold text-gray-700">Description</label>
                <textarea name="description" id="description" rows="3" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">{{ old('description', $product->description) }}</textarea>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="price_mode" class="mb-1 block text-sm font-semibold text-gray-700">Mode de prix *</label>
                    <select name="price_mode" id="price_mode" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#A33B36]">
                        <option value="fixed" @selected(old('price_mode', $product->price_mode) === 'fixed')>Prix fixe</option>
                        <option value="from" @selected(old('price_mode', $product->price_mode) === 'from')>À partir de</option>
                        <option value="on_request" @selected(old('price_mode', $product->price_mode) === 'on_request')>Sur demande</option>
                    </select>
                </div>
                <div>
                    <label for="price" class="mb-1 block text-sm font-semibold text-gray-700">Prix (FCFA)</label>
                    <input type="number" name="price" id="price" value="{{ old('price', $product->price) }}" min="0" step="100" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    @error('price')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="stock" class="mb-1 block text-sm font-semibold text-gray-700">Stock *</label>
                    <input type="number" name="stock" id="stock" value="{{ old('stock', $product->stock) }}" min="0" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4 rounded-xl bg-gray-50 p-4">
                <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
                    <input type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $product->is_visible)) class="h-4 w-4 rounded border-gray-300 text-[#A33B36] focus:ring-[#A33B36]">
                    Visible sur le site public
                </label>
                <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
                    <input type="checkbox" name="is_available" value="1" @checked(old('is_available', $product->is_available)) class="h-4 w-4 rounded border-gray-300 text-[#A33B36] focus:ring-[#A33B36]">
                    Disponible à la vente
                </label>
            </div>
<div class="flex items-center justify-between border-t border-gray-100 pt-4">
    <button type="submit" form="delete-product-form" onclick="return confirm('Archiver ce produit ? Il restera visible dans l\'historique des commandes.');" class="text-sm font-semibold text-red-600 hover:underline">
        Archiver
    </button>
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.products.index') }}" class="text-sm font-semibold text-gray-500 hover:text-gray-700">Annuler</a>
        <button type="submit" class="rounded-xl bg-[#A33B36] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#8F302C]">Mettre à jour</button>
    </div>
</div>

        </form>
        {{-- Formulaire séparé pour l'archivage (ne pas imbriquer dans le formulaire de mise à jour) --}}
<form id="delete-product-form" method="POST" action="{{ route('admin.products.destroy', $product) }}" class="hidden">
    @csrf @method('DELETE')
</form>
    </div>
</div>
@endsection
