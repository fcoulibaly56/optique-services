@extends('layouts.admin')

@section('title', 'RDV ' . $appointment->reference)

@section('content')
<div class="min-h-screen bg-[#F9F8F6] py-6 px-4 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-5xl space-y-5">
        <a href="{{ route('admin.appointments.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-gray-500 hover:text-[#A33B36]">← Retour aux rendez-vous</a>

        {{-- En-tête --}}
        <header class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Rendez-vous</p>
                    <h1 class="mt-1 font-serif text-2xl font-bold text-gray-900">{{ $appointment->reference }}</h1>
                    <p class="mt-1 text-sm text-gray-500">Créé le {{ $appointment->created_at->format('d/m/Y à H:i') }}</p>
                </div>
                <div class="flex flex-col items-end gap-2">
                    <span class="inline-flex rounded-full px-3 py-1 text-sm font-semibold ring-1 ring-inset {{ $appointment->status_color }}">
                        {{ $appointment->status_label }}
                    </span>
                    {{-- BOUTON GLOBAL DE COMMANDE --}}
                    <a href="{{ route('admin.orders.create', [
                        'customer_id' => $appointment->customer_id,
                        'product_id' => $appointment->product_id,
                        'prescription_id' => $appointment->prescription?->id,
                        'appointment_id' => $appointment->id
                    ]) }}" class="inline-flex items-center gap-2 rounded-xl bg-[#A33B36] px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-[#8F302C]">
                        🛒 Créer une commande
                    </a>
                </div>
            </div>
        </header>

        <section class="grid gap-4 sm:grid-cols-2">
            {{-- Bloc Client --}}
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 border-b border-gray-100 pb-2 font-serif text-base font-bold text-gray-900">Client</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex gap-3"><dt class="w-24 shrink-0 text-gray-500">Nom complet</dt><dd class="font-semibold text-gray-900">{{ $appointment->display_name }}</dd></div>
                    <div class="flex gap-3"><dt class="w-24 shrink-0 text-gray-500">Téléphone</dt><dd class="font-semibold text-gray-900">{{ $appointment->display_phone }}</dd></div>
                </dl>
                <div class="mt-4 pt-4 border-t border-gray-100">
                    <a href="{{ route('admin.messages.start', ['customer_id' => $appointment->customer_id, 'draft' => 'Bonjour ' . $appointment->display_name . ', concernant votre rendez-vous ' . $appointment->reference . '...']) }}" class="inline-flex items-center gap-2 rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-200 transition">
    💬 Discuter avec le client
</a>
                </div>
            </div>

            {{-- Bloc RDV --}}
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 border-b border-gray-100 pb-2 font-serif text-base font-bold text-gray-900">Détails</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex gap-3"><dt class="w-24 shrink-0 text-gray-500">Motif</dt><dd class="font-semibold text-gray-900">{{ $appointment->motive_label }}</dd></div>
                    <div class="flex gap-3"><dt class="w-24 shrink-0 text-gray-500">Date</dt><dd class="font-semibold text-gray-900">{{ $appointment->requested_at->format('d/m/Y à H:i') }}</dd></div>
                </dl>
            </div>
        </section>

        {{-- Bloc MONTURE --}}
        @if($appointment->hasFrame())
            <section class="rounded-2xl border border-purple-200 bg-purple-50 p-5 shadow-sm">
                <div class="flex items-start gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white text-lg shadow-sm">👓</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold uppercase tracking-wide text-purple-800">Monture choisie par le client</p>
                        <p class="mt-1 font-semibold text-purple-900">{{ $appointment->frame_display }}</p>
                        @if($appointment->product)
                            <p class="mt-1 text-xs text-purple-700">
                                Prix : {{ number_format((float) $appointment->product->price, 0, ',', ' ') }} FCFA · Stock : {{ $appointment->product->stock }}
                                @if($appointment->product->stock <= 0)
                                    <span class="ml-1 rounded-full bg-[#FCEDEC] px-1.5 py-0.5 font-bold text-[#8F302C]">RUPTURE</span>
                                @endif
                            </p>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- Bloc ORDONNANCE --}}
        @if($appointment->prescription)
            @php($p = $appointment->prescription)
            <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-start gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-[#FCEDEC] text-lg">📄</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold uppercase tracking-wide text-[#8F302C]">Ordonnance téléversée</p>
                        <p class="mt-1 font-semibold text-gray-900">{{ $p->original_name }}</p>
                        <p class="mt-1 text-xs text-gray-500">
                            {{ $p->file_size_for_humans }} · Statut :
                            <span class="rounded-full px-1.5 py-0.5 text-[10px] font-semibold ring-1 ring-inset {{ $p->status_color }}">{{ $p->status_label }}</span>
                        </p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <a href="{{ route('admin.prescriptions.show', $p) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-[#A33B36] px-3 py-1.5 text-xs font-bold text-white transition hover:bg-[#8F302C]">
                                🔍 Consulter / Saisir les données
                            </a>
                            <a href="{{ route('admin.orders.create', ['customer_id' => $appointment->customer_id, 'prescription_id' => $p->id, 'appointment_id' => $appointment->id]) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-emerald-700">
                                🛒 Commander avec cette ordonnance
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        @else
            <section class="rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-5 text-center">
                <p class="text-sm text-gray-500">Aucune ordonnance téléversée pour ce rendez-vous.</p>
            </section>
        @endif

        {{-- Mise à jour du statut --}}
        @if($appointment->status !== 'termine')
            <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 font-serif text-base font-bold text-gray-900">Mettre à jour le rendez-vous</h2>
                <form action="{{ route('admin.appointments.update-status', $appointment) }}" method="POST" class="grid gap-3 sm:grid-cols-4">
                    @csrf @method('PATCH')
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-500">Statut</label>
                        <select name="status" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                            @foreach(['en_attente' => 'En attente', 'confirme' => 'Confirmer', 'deplace' => 'Déplacer', 'termine' => 'Terminé', 'annule' => 'Annulé'] as $val => $label)
                                <option value="{{ $val }}" @selected($appointment->status === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-500">Date (si déplacé)</label>
                        <input type="datetime-local" name="proposed_at" value="{{ $appointment->proposed_at?->format('Y-m-d\TH:i') }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-gray-500">Commentaire</label>
                        <input type="text" name="comment" value="{{ old('comment', $appointment->comment) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-4">
                        <button type="submit" class="rounded-xl bg-[#A33B36] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#8F302C]">Mettre à jour</button>
                    </div>
                </form>
            </section>
        @endif
    </div>
</div>
@endsection
