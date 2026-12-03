@extends('layouts.admin')

@section('title', 'Gestion des Rendez-vous')

@section('content')
<div class="py-6 px-4 sm:px-6 lg:px-8 bg-[#F9F8F6] min-h-screen">
    <div class="mx-auto max-w-7xl space-y-5">

        {{-- En-tête --}}
        <header class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#A33B36]">Planning & Demandes</p>
                <h1 class="mt-1 font-serif text-2xl font-bold text-gray-900 sm:text-3xl">Rendez-vous</h1>
                <p class="mt-1 text-sm text-gray-500">Suivi des visites boutique et des demandes en ligne.</p>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                <div class="rounded-xl bg-white px-3 py-2 shadow-sm ring-1 ring-gray-200">
                    <span class="block text-[10px] font-bold uppercase tracking-wide text-gray-500">Aujourd'hui</span>
                    <span class="font-serif text-lg font-bold text-[#A33B36]">{{ $counters['today'] }}</span>
                </div>
                <div class="rounded-xl bg-white px-3 py-2 shadow-sm ring-1 ring-gray-200">
                    <span class="block text-[10px] font-bold uppercase tracking-wide text-gray-500">En attente</span>
                    <span class="font-serif text-lg font-bold text-amber-600">{{ $counters['pending'] }}</span>
                </div>
                <div class="rounded-xl bg-white px-3 py-2 shadow-sm ring-1 ring-gray-200">
                    <span class="block text-[10px] font-bold uppercase tracking-wide text-gray-500">Confirmés</span>
                    <span class="font-serif text-lg font-bold text-emerald-600">{{ $counters['confirmed'] }}</span>
                </div>
                <a href="{{ route('admin.prescriptions.index') }}" class="rounded-xl bg-[#FCEDEC] px-3 py-2 shadow-sm ring-1 ring-[#EBC7C4] transition hover:bg-[#f9e0dc]">
                    <span class="block text-[10px] font-bold uppercase tracking-wide text-[#8F302C]">Ordonnances</span>
                    <span class="font-serif text-lg font-bold text-[#8F302C]">{{ $counters['pending_prescriptions'] }}</span>
                </a>
            </div>
        </header>

        {{-- Onglets --}}
        <nav class="flex gap-2 overflow-x-auto rounded-2xl bg-white p-1.5 shadow-sm ring-1 ring-gray-200" role="tablist">
            @php
                $tabs = [
                    ['filter' => null,               'label' => 'Tous',              'count' => null],
                    ['filter' => 'with_frame',       'label' => 'Avec monture',      'count' => $counters['with_frame']],
                    ['filter' => 'pending_prescription', 'label' => 'Ordonnances à traiter', 'count' => $counters['pending_prescriptions']],
                    ['filter' => 'with_prescription','label' => 'Avec ordonnance',   'count' => null],
                ];
                $currentFilter = request('filter');
            @endphp
            @foreach($tabs as $tab)
                <a href="{{ route('admin.appointments.index', array_filter(['filter' => $tab['filter'], 'status' => request('status'), 'date' => request('date'), 'search' => request('search')])) }}"
                   class="shrink-0 rounded-xl px-3 py-2 text-xs font-semibold transition
                          {{ $currentFilter === $tab['filter'] ? 'bg-[#A33B36] text-white shadow' : 'text-gray-600 hover:bg-gray-100' }}">
                    {{ $tab['label'] }}
                    @if($tab['count'] !== null && $tab['count'] > 0)
                        <span class="ml-1 inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[10px] {{ $currentFilter === $tab['filter'] ? 'bg-white/25' : 'bg-[#A33B36]/10 text-[#8F302C]' }}">{{ $tab['count'] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        {{-- Filtres --}}
        <form method="GET" action="{{ route('admin.appointments.index') }}" class="grid gap-2 rounded-2xl bg-white p-3 shadow-sm ring-1 ring-gray-200 sm:grid-cols-4">
            @if(request('filter'))<input type="hidden" name="filter" value="{{ request('filter') }}">@endif
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Client, réf, monture…" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#A33B36] focus:ring-[#A33B36]">
            <select name="status" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#A33B36]">
                <option value="">Tous statuts</option>
                @foreach(['en_attente' => 'En attente', 'confirme' => 'Confirmé', 'termine' => 'Terminé', 'annule' => 'Annulé', 'deplace' => 'Déplacé'] as $val => $label)
                    <option value="{{ $val }}" @selected(request('status') === $val)>{{ $label }}</option>
                @endforeach
            </select>
            <input type="date" name="date" value="{{ request('date') }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#A33B36]">
            <button type="submit" class="rounded-xl bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">Filtrer</button>
        </form>

        {{-- Mobile : Cartes --}}
        <div class="md:hidden space-y-3">
            @forelse($appointments as $appointment)
                <article class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm ring-l-4 ring-[#A33B36]">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[10px] font-mono font-bold text-[#A33B36]">{{ $appointment->reference }}</p>
                            <p class="mt-1 truncate font-semibold text-gray-900">{{ $appointment->display_name }}</p>
                            <p class="text-xs text-gray-500">{{ $appointment->display_phone }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-1 text-[10px] font-semibold ring-1 ring-inset {{ $appointment->status_color }}">
                            {{ $appointment->status_label }}
                        </span>
                    </div>
                    <div class="mt-3 space-y-1 text-xs text-gray-600">
                        <p><span class="text-gray-400">Motif :</span> {{ $appointment->motive_label }}</p>
                        <p><span class="text-gray-400">Date :</span> {{ $appointment->requested_at->format('d/m/Y à H:i') }}</p>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @if($appointment->hasFrame())
                            <span class="inline-flex items-center gap-1 rounded-full bg-purple-50 px-2.5 py-1 text-[10px] font-semibold text-purple-800 ring-1 ring-inset ring-purple-200">
                                👓 {{ $appointment->frame_display }}
                            </span>
                        @endif
                        @if($appointment->prescription)
                            <a href="{{ route('admin.prescriptions.show', $appointment->prescription) }}" class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-semibold ring-1 ring-inset {{ $appointment->prescription->status_color }}">
                                📄 Ordonnance · {{ $appointment->prescription->status_label }}
                            </a>
                        @endif
                    </div>
                    <a href="{{ route('admin.appointments.show', $appointment) }}" class="mt-3 flex items-center justify-between rounded-lg border-t border-gray-100 pt-2.5 text-xs font-bold text-[#A33B36]">
                        Voir le détail <span aria-hidden="true">→</span>
                    </a>
                </article>
            @empty
                <p class="rounded-xl bg-white p-8 text-center text-sm text-gray-500 ring-1 ring-gray-200">Aucun rendez-vous trouvé.</p>
            @endforelse
        </div>

        {{-- Desktop : Tableau --}}
        <div class="hidden overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-200 md:block">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50/80">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Réf.</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Client</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Motif</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Date</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Monture / Ordonnance</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Statut</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($appointments as $appointment)
                            <tr class="transition hover:bg-[#FCFAF9]">
                                <td class="whitespace-nowrap px-4 py-4 text-xs font-mono font-bold text-[#A33B36]">{{ $appointment->reference }}</td>
                                <td class="px-4 py-4 text-sm">
                                    <p class="font-semibold text-gray-900">{{ $appointment->display_name }}</p>
                                    <p class="text-xs text-gray-500">{{ $appointment->display_phone }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-600">{{ $appointment->motive_label }}</td>
                                <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-600">{{ $appointment->requested_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-4 text-xs">
                                    <div class="flex flex-col gap-1">
                                        @if($appointment->hasFrame())
                                            <span class="inline-flex w-fit items-center gap-1 rounded-full bg-purple-50 px-2 py-0.5 font-semibold text-purple-800 ring-1 ring-inset ring-purple-200">
                                                👓 {{ $appointment->frame_display }}
                                            </span>
                                        @endif
                                        @if($appointment->prescription)
                                            <a href="{{ route('admin.prescriptions.show', $appointment->prescription) }}" class="inline-flex w-fit items-center gap-1 rounded-full px-2 py-0.5 font-semibold ring-1 ring-inset {{ $appointment->prescription->status_color }}">
                                                📄 {{ $appointment->prescription->status_label }}
                                            </a>
                                        @endif
                                        @if(! $appointment->hasFrame() && ! $appointment->prescription)
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $appointment->status_color }}">
                                        {{ $appointment->status_label }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-right text-sm">
                                    <a href="{{ route('admin.appointments.show', $appointment) }}" class="rounded-lg bg-red-50 px-3 py-1.5 text-xs font-semibold text-[#A33B36] transition hover:bg-red-100">Détails</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500">Aucun rendez-vous trouvé.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($appointments, 'links'))
                <div class="border-t border-gray-100 px-4 py-4">{{ $appointments->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
