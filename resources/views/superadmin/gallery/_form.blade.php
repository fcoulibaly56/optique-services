@php
    $isEdit = isset($galleryItem) && $galleryItem->exists;
@endphp

<form action="{{ $action }}" method="POST" enctype="multipart/form-data" class="space-y-6 bg-white p-6 rounded-xl shadow-sm border border-gray-200">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Colonne Infos -->
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium mb-1">Nom de la photo *</label>
                <input type="text" name="name" value="{{ old('name', $galleryItem->name ?? '') }}" required class="w-full rounded-md border-gray-300 text-sm focus:ring-optique-red focus:border-optique-red">
                @error('name')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Lier à un produit (Optionnel)</label>
                <select name="product_id" class="w-full rounded-md border-gray-300 text-sm focus:ring-optique-red focus:border-optique-red">
                    <option value="">-- Photo d'ambiance (aucun produit lié) --</option>
                    @foreach($products as $prod)
                        <option value="{{ $prod->id }}" @selected(old('product_id', $galleryItem->product_id ?? '') == $prod->id)>
                            {{ $prod->reference ? $prod->reference . ' - ' : '' }}{{ $prod->name }}
                            ({{ number_format($prod->price, 0, ',', ' ') }} FCFA)
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-gray-500 mt-1">Si lié, la photo affichera le prix, la référence et le stock du produit sur le site public.</p>
                @error('product_id')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Note / Description</label>
                <textarea name="note" rows="3" class="w-full rounded-md border-gray-300 text-sm focus:ring-optique-red focus:border-optique-red">{{ old('note', $galleryItem->note ?? '') }}</textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Position d'affichage</label>
                    <input type="number" name="position" value="{{ old('position', $galleryItem->position ?? 0) }}" class="w-full rounded-md border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Image (Fichier) {{ $isEdit ? '(Laisser vide pour garder)' : '*' }}</label>
                    <input type="file" name="image" accept="image/*" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-optique-red/10 file:text-optique-red hover:file:bg-optique-red/20">
                    @if($isEdit && $galleryItem->image_path)
                        <img src="{{ $galleryItem->image_url }}" class="mt-2 h-16 w-16 object-cover rounded-md border">
                    @endif
                    @error('image')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        <!-- Colonne Catégories & Options -->
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium mb-2">Catégories (Filtres publics)</label>
                <div class="space-y-2 max-h-48 overflow-y-auto border rounded-md p-3 bg-gray-50">
                    @foreach($categories as $cat)
                        <label class="flex items-center gap-2 text-sm cursor-pointer">
                            <input type="checkbox" name="categories[]" value="{{ $cat->id }}"
                                @checked(in_array($cat->id, old('categories', $isEdit ? $galleryItem->categories->pluck('id')->toArray() : [])))
                                class="rounded text-optique-red focus:ring-optique-red">
                            {{ $cat->name }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="space-y-3 border-t pt-4">
                <label class="flex items-center gap-2 text-sm font-medium cursor-pointer">
                    <input type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $galleryItem->is_visible ?? true)) class="rounded text-optique-red focus:ring-optique-red">
                    Visible sur le site public
                </label>
                <label class="flex items-center gap-2 text-sm font-medium cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $galleryItem->is_featured ?? false)) class="rounded text-optique-red focus:ring-optique-red">
                    Mettre en avant (Coup de cœur)
                </label>
            </div>
        </div>
    </div>

    <div class="flex justify-end border-t pt-4">
        <button type="submit" class="bg-[#A33B36] text-white px-6 py-2.5 rounded-md text-sm font-semibold hover:bg-[#8F302C] transition">
            Enregistrer
        </button>
    </div>
</form>
