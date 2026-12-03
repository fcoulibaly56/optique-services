@extends('layouts.admin')

@section('title', 'Ordonnances — Optique Services')

@section('content')
<div class="min-h-screen bg-[#F9F8F6] py-6 px-4 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-7xl space-y-5">

        <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#A33B36]">Suivi médical</p>
                <h1 class="mt-1 font-serif text-2xl font-bold text-gray-900 sm:text-3xl">Ordonnances</h1>
                <p class="mt-1 text-sm text-gray-500">Téléversées par les clients via le formulaire de RDV.</p>
            </div>
        </header>

        {{-- Onglets statut (Correction des clés) --}}
        <nav class="flex gap-2 overflow-x-auto rounded-2xl bg-white p-1.5 shadow-sm ring-1 ring-gray-200">
            @foreach([
                'pending'   => ['label' => 'À traiter', 'count' => $counters['pending'],   'color' => 'text-amber-600'],
                'validated' => ['label' => 'Validées',  'count' => $counters['validated'], 'color' => 'text-emerald-600'],
                'rejected'  => ['label' => 'Refusées',  'count' => $counters['rejected'],  'color' => 'text-[#8F302C]'],
                'all'       => ['label' => 'Toutes',    'count' => $counters['all'],       'color' => 'text-gray-600'],
            ] as $key => $tab)
                <a href="{{ route('admin.prescriptions.index', ['status' => $key, 'search' => request('search')]) }}"
                   class="shrink-0 rounded-xl px-3 py-2 text-xs font-semibold transition {{ $status === $key ? 'bg-[#A33B36] text-white shadow' : 'text-gray-600 hover:bg-gray-100' }}">
                    {{ $tab['label'] }}
                    <span class="ml-1 inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[10px] {{ $status === $key ? 'bg-white/25' : 'bg-gray-100 ' . $tab['color'] }}">{{ $tab['count'] }}</span>
                </a>
            @endforeach
        </nav>

        {{-- Recherche --}}
        <form method="GET" action="{{ route('admin.prescriptions.index') }}" class="flex gap-2 rounded-2xl bg-white p-3 shadow-sm ring-1 ring-gray-200">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Nom client, téléphone, nom du fichier…"
                   class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#A33B36]">
            <button type="submit" class="rounded-xl bg-gray-900 px-4 py-2 text-sm font-semibold text-white">Chercher</button>
        </form>

        {{-- Cartes mobile --}}
        <div class="md:hidden space-y-3">
            @forelse($prescriptions as $p)
                <a href="{{ route('admin.prescriptions.show', $p) }}"
                   class="block rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200 transition hover:bg-[#FCFAF9]">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-gray-900">{{ $p->customer?->full_name ?? '—' }}</p>
                            <p class="text-xs text-gray-500">{{ $p->customer?->phone ?? '—' }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-1 text-[10px] font-semibold ring-1 ring-inset {{ $p->status_color }}">{{ $p->status_label }}</span>
                    </div>
                    <p class="mt-2 truncate text-xs text-gray-600">📄 {{ $p->original_name }}</p>
                    <p class="mt-1 text-[10px] text-gray-400">Reçue le {{ $p->created_at->format('d/m/Y à H:i') }}</p>
                </a>
            @empty
                <p class="rounded-xl bg-white p-8 text-center text-sm text-gray-500 ring-1 ring-gray-200">Aucune ordonnance.</p>
            @endforelse
        </div>

        {{-- Tableau desktop --}}
        <div class="hidden overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-200 md:block">
            <table class="min-w-full divide-y divide-gray-100">
                <thead class="bg-gray-50/80">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Client</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Fichier</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Reçue</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Statut</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($prescriptions as $p)
                        <tr class="transition hover:bg-[#FCFAF9]">
                            <td class="px-4 py-4 text-sm">
                                <p class="font-semibold text-gray-900">{{ $p->customer?->full_name ?? '—' }}</p>
                                <p class="text-xs text-gray-500">{{ $p->customer?->phone ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-4 text-sm text-gray-700">
                                <span class="inline-flex items-center gap-1">{{ $p->isPdf() ? '📄' : '🖼️' }} {{ Str::limit($p->original_name, 40) }}</span>
                                <p class="text-xs text-gray-400">{{ $p->file_size_for_humans }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-xs text-gray-500">{{ $p->created_at->format('d/m/Y H:i') }}</td>
                            <td class="whitespace-nowrap px-4 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $p->status_color }}">{{ $p->status_label }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-right text-sm">
                                <a href="{{ route('admin.prescriptions.show', $p) }}" class="rounded-lg bg-red-50 px-3 py-1.5 text-xs font-semibold text-[#A33B36] hover:bg-red-100">Consulter</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">Aucune ordonnance.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if(method_exists($prescriptions, 'links'))
                <div class="border-t border-gray-100 px-4 py-4">{{ $prescriptions->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
