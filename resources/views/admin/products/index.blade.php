@extends('layouts.admin')
@section('title', 'Produits & alertes — Optique Services')

@section('content')
<div class="min-h-full bg-[#F9F8F6] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
    <div class="mx-auto max-w-7xl space-y-6">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#A33B36]">Gestion du catalogue</p>
                <h1 class="mt-1 font-serif text-2xl font-bold text-gray-900 sm:text-3xl">Produits &amp; alertes</h1>
                <p class="mt-1 text-sm text-gray-500">Références, prix et niveaux de stock.</p>
            </div>
            <a href="{{ route('admin.products.create') }}" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#A33B36] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#8F302C] sm:w-auto">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14"></path></svg>
                Nouveau produit
            </a>
        </header>

        {{-- Filtres --}}
        <form method="GET" action="{{ route('admin.products.index') }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
            <div class="grid gap-3 sm:grid-cols-4">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Rechercher (nom, référence)…" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#A33B36] focus:ring-[#A33B36]">
                <select name="category" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#A33B36]">
                    <option value="">Toutes catégories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(request('category') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
                <select name="stock" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#A33B36]">
                    <option value="">Tous les stocks</option>
                    <option value="out" @selected(request('stock') === 'out')>Rupture</option>
                    <option value="low" @selected(request('stock') === 'low')>Stock faible</option>
                    <option value="in" @selected(request('stock') === 'in')>En stock</option>
                </select>
                <button type="submit" class="rounded-xl bg-gray-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-gray-800">Filtrer</button>
            </div>
        </form>

        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm" aria-label="Liste des produits">
            <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-4 py-4 sm:px-6">
                <div>
                    <h2 class="font-serif text-lg font-semibold text-gray-900">Catalogue produits</h2>
                    <p class="mt-0.5 text-xs text-gray-500">{{ $products->total() }} {{ $products->total() === 1 ? 'référence' : 'références' }}</p>
                </div>
            </div>

            @if($products->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-gray-50/80">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Réf.</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Produit</th>
                                <th scope="col" class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 sm:table-cell">Catégorie</th>
                                <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Prix</th>
                                <th scope="col" class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">Stock</th>
                                <th scope="col" class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">État</th>
                                <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($products as $product)
                                <tr class="transition hover:bg-[#FCFAF9]">
                                    <td class="whitespace-nowrap px-4 py-4 text-sm font-bold text-[#A33B36]">{{ $product->reference ?? '—' }}</td>
                                    <td class="px-4 py-4 text-sm">
                                        <p class="font-medium text-gray-900">{{ $product->name }}</p>
                                        @if($product->brand)
                                            <p class="text-xs text-gray-500">{{ $product->brand }}</p>
                                        @endif
                                    </td>
                                    <td class="hidden whitespace-nowrap px-4 py-4 text-sm text-gray-500 sm:table-cell">{{ $product->category?->name ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-4 py-4 text-right text-sm font-medium text-gray-800">
                                        @if($product->price_mode === 'on_request')
                                            <span class="text-xs italic text-gray-500">Sur demande</span>
                                        @elseif($product->price_mode === 'from')
                                            Dès {{ number_format((float) $product->price, 0, ',', ' ') }}
                                        @else
                                            {{ number_format((float) $product->price, 0, ',', ' ') }}
                                        @endif
                                        <span class="text-xs text-gray-400">FCFA</span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-center">
                                        @if($product->isOutOfStock())
                                            <span class="inline-flex rounded-full bg-[#FCEDEC] px-2.5 py-1 text-xs font-semibold text-[#8F302C] ring-1 ring-inset ring-[#EBC7C4]">Rupture</span>
                                        @elseif($product->isLowStock())
                                            <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">Faible · {{ $product->stock }}</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-200">En stock · {{ $product->stock }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-center">
                                        <div class="flex items-center justify-center gap-1">
                                            <form method="POST" action="{{ route('admin.products.toggle-visibility', $product) }}" class="inline">
                                                @csrf @method('PATCH')
                                                <button type="submit" title="{{ $product->is_visible ? 'Masquer du public' : 'Publier' }}" class="rounded-full p-1.5 text-sm transition hover:bg-gray-100 {{ $product->is_visible ? 'text-emerald-600' : 'text-gray-400' }}">
                                                    {{ $product->is_visible ? '👁' : '🚫' }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.products.toggle-availability', $product) }}" class="inline">
                                                @csrf @method('PATCH')
                                                <button type="submit" title="{{ $product->is_available ? 'Marquer indisponible' : 'Marquer disponible' }}" class="rounded-full p-1.5 text-sm transition hover:bg-gray-100 {{ $product->is_available ? 'text-emerald-600' : 'text-amber-600' }}">
                                                    {{ $product->is_available ? '✓' : '⏸' }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-right text-sm">
                                        <a href="{{ route('admin.products.edit', $product) }}" class="font-semibold text-[#A33B36] hover:underline">Modifier</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-5 py-12 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-500" aria-hidden="true">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                    </span>
                    <h3 class="mt-3 text-sm font-semibold text-gray-900">Aucun produit</h3>
                    <p class="mt-1 text-sm text-gray-500">Créez votre première référence au catalogue.</p>
                    <a href="{{ route('admin.products.create') }}" class="mt-4 inline-flex min-h-10 items-center justify-center rounded-xl bg-[#A33B36] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#8F302C]">Créer un produit</a>
                </div>
            @endif

            @if(method_exists($products, 'links'))
                <div class="border-t border-gray-100 px-4 py-4 sm:px-6">{{ $products->links() }}</div>
            @endif
        </section>
    </div>
</div>
@endsection
