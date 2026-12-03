@extends('layouts.admin')
@section('title', 'Nouveau produit — Optique Services')

@section('content')
<div class="min-h-screen bg-[#F9F8F6] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
    <div class="mx-auto max-w-3xl">
        <header class="mb-6">
            <a href="{{ route('admin.products.index') }}" class="text-xs font-semibold text-gray-500 hover:text-[#A33B36]">← Retour aux produits</a>
            <h1 class="mt-2 font-serif text-2xl font-bold text-gray-900 sm:text-3xl">Nouveau produit</h1>
            <p class="mt-1 text-sm text-gray-500">Créez une référence au catalogue. Le produit sera masqué au public jusqu'à publication.</p>
        </header>

        <form action="{{ route('admin.products.store') }}" method="POST" class="space-y-5 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            @csrf

            <div>
                <label for="name" class="mb-1 block text-sm font-semibold text-gray-700">Nom du produit *</label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#A33B36] focus:ring-[#A33B36]" placeholder="Ex: Ray-Ban Aviator Or">
                @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="reference" class="mb-1 block text-sm font-semibold text-gray-700">Référence</label>
                    <input type="text" name="reference" id="reference" value="{{ old('reference') }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm font-mono focus:border-[#A33B36]" placeholder="Ex: MT-001">
                    <p class="mt-1 text-xs text-gray-500">Identifiant unique (visible dans les commandes).</p>
                    @error('reference')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="category_id" class="mb-1 block text-sm font-semibold text-gray-700">Catégorie *</label>
                    <select name="category_id" id="category_id" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#A33B36]">
                        <option value="">Choisir…</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('category_id') == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="brand" class="mb-1 block text-sm font-semibold text-gray-700">Marque</label>
                    <input type="text" name="brand" id="brand" value="{{ old('brand') }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="material" class="mb-1 block text-sm font-semibold text-gray-700">Matériau</label>
                    <input type="text" name="material" id="material" value="{{ old('material') }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm" placeholder="Acétate, métal…">
                </div>
                <div>
                    <label for="size" class="mb-1 block text-sm font-semibold text-gray-700">Taille</label>
                    <input type="text" name="size" id="size" value="{{ old('size') }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label for="description" class="mb-1 block text-sm font-semibold text-gray-700">Description</label>
                <textarea name="description" id="description" rows="3" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">{{ old('description') }}</textarea>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="price_mode" class="mb-1 block text-sm font-semibold text-gray-700">Mode de prix *</label>
                    <select name="price_mode" id="price_mode" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#A33B36]">
                        <option value="fixed" @selected(old('price_mode') === 'fixed')>Prix fixe</option>
                        <option value="from" @selected(old('price_mode') === 'from')>À partir de</option>
                        <option value="on_request" @selected(old('price_mode') === 'on_request')>Sur demande</option>
                    </select>
                </div>
                <div>
                    <label for="price" class="mb-1 block text-sm font-semibold text-gray-700">Prix (FCFA)</label>
                    <input type="number" name="price" id="price" value="{{ old('price') }}" min="0" step="100" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-gray-500">Requis sauf si "Sur demande".</p>
                    @error('price')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="stock" class="mb-1 block text-sm font-semibold text-gray-700">Stock initial *</label>
                    <input type="number" name="stock" id="stock" value="{{ old('stock', 0) }}" min="0" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-4">
                <a href="{{ route('admin.products.index') }}" class="text-sm font-semibold text-gray-500 hover:text-gray-700">Annuler</a>
                <button type="submit" class="rounded-xl bg-[#A33B36] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#8F302C]">Enregistrer</button>
            </div>
        </form>
    </div>
</div>
@endsection
