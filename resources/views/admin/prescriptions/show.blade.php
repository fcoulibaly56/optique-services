@extends('layouts.admin')

@section('title', 'Ordonnance · ' . ($prescription->customer?->full_name ?? 'Client'))

@section('content')
<div class="min-h-screen bg-[#F9F8F6] py-6 px-4 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-5xl space-y-5">
        <a href="{{ route('admin.prescriptions.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-gray-500 hover:text-[#A33B36]">← Retour aux ordonnances</a>

        <header class="flex flex-col gap-3 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Ordonnance</p>
                <h1 class="mt-1 font-serif text-2xl font-bold text-gray-900">{{ $prescription->original_name }}</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Reçue le {{ $prescription->created_at->format('d/m/Y à H:i') }} · {{ $prescription->file_size_for_humans }}
                </p>
            </div>
            <span class="inline-flex w-fit rounded-full px-3 py-1 text-sm font-semibold ring-1 ring-inset {{ $prescription->status_color }}">
                {{ $prescription->status_label }}
            </span>
        </header>

        <section class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <h2 class="mb-3 border-b border-gray-100 pb-2 font-serif text-base font-bold text-gray-900">Client</h2>
                <dl class="space-y-1.5 text-sm">
                    <div class="flex gap-3"><dt class="w-24 shrink-0 text-gray-500">Nom complet</dt><dd class="font-semibold text-gray-900">{{ $prescription->customer?->full_name ?? '—' }}</dd></div>
                    <div class="flex gap-3"><dt class="w-24 shrink-0 text-gray-500">Téléphone</dt><dd class="font-semibold text-gray-900">{{ $prescription->customer?->phone ?? '—' }}</dd></div>
                </dl>
            </div>

            @if($prescription->appointment)
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <h2 class="mb-3 border-b border-gray-100 pb-2 font-serif text-base font-bold text-gray-900">Rendez-vous lié</h2>
                    <dl class="space-y-1.5 text-sm">
                        <div class="flex gap-3"><dt class="w-24 shrink-0 text-gray-500">Référence</dt><dd class="font-semibold text-gray-900">{{ $prescription->appointment->reference }}</dd></div>
                        <div class="flex gap-3"><dt class="w-24 shrink-0 text-gray-500">Date</dt><dd>{{ $prescription->appointment->requested_at->format('d/m/Y à H:i') }}</dd></div>
                        @if($prescription->appointment->hasFrame())
                            <div class="flex gap-3 mt-2 pt-2 border-t border-gray-100">
                                <dt class="w-24 shrink-0 text-gray-500">Monture</dt>
                                <dd class="font-bold text-[#A33B36]">👓 {{ $prescription->appointment->frame_display }}</dd>
                            </div>
                        @endif
                    </dl>
                    <a href="{{ route('admin.appointments.show', $prescription->appointment) }}" class="mt-3 inline-flex text-xs font-semibold text-[#A33B36] hover:underline">Voir le rendez-vous →</a>
                </div>
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-200">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-3">
                <h2 class="font-serif text-base font-bold text-gray-900">Aperçu du document</h2>
                <a href="{{ route('admin.prescriptions.file', $prescription) }}" target="_blank" class="text-xs font-semibold text-[#A33B36] hover:underline">Ouvrir en grand ↗</a>
            </div>
            <div class="bg-gray-50 p-4">
                @if($prescription->isPdf())
                    <iframe src="{{ route('admin.prescriptions.file', $prescription) }}" class="h-[600px] w-full rounded-lg border border-gray-200 bg-white" title="Aperçu de l'ordonnance"></iframe>
                @elseif($prescription->isImage())
                    <img src="{{ route('admin.prescriptions.file', $prescription) }}" alt="Ordonnance" class="mx-auto max-h-[600px] rounded-lg shadow-sm">
                @else
                    <p class="text-center text-sm text-gray-500">Aperçu non disponible. <a href="{{ route('admin.prescriptions.file', $prescription) }}" class="font-semibold text-[#A33B36] hover:underline">Télécharger le fichier</a></p>
                @endif
            </div>
        </section>

        {{-- FORMULAIRES : UNIQUEMENT SI EN ATTENTE --}}
        @if($prescription->status === 'pending')
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <h2 class="mb-4 font-serif text-base font-bold text-gray-900">Valider l'ordonnance</h2>
                <form action="{{ route('admin.prescriptions.validate', $prescription) }}" method="POST" class="space-y-4">
                    @csrf @method('PATCH')
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-500">Nom du médecin</label>
                            <input type="text" name="doctor_name" value="{{ old('doctor_name', $prescription->doctor_name) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-500">Date de l'ordonnance</label>
                            <input type="date" name="prescription_date" value="{{ old('prescription_date', $prescription->prescription_date?->format('Y-m-d')) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-500">Type de verres</label>
                            <input type="text" name="lens_type" value="{{ old('lens_type', $prescription->lens_type) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <details class="rounded-xl bg-gray-50 p-3" open>
                        <summary class="cursor-pointer text-sm font-semibold text-gray-700">Saisir les valeurs optiques</summary>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            @foreach(['od' => 'Œil droit (OD)', 'og' => 'Œil gauche (OG)'] as $side => $label)
                                <fieldset class="rounded-lg bg-white p-3 ring-1 ring-gray-200">
                                    <legend class="px-1 text-xs font-bold text-[#A33B36]">{{ $label }}</legend>
                                    <div class="grid grid-cols-6 gap-1 text-xs">
                                        @foreach(['sph' => 'SPH', 'cyl' => 'CYL', 'axis' => 'AXE', 'add' => 'ADD', 'eip' => 'EIP', 'ii' => 'II'] as $k => $lbl)
                                            <label class="block">
                                                <span class="text-gray-500">{{ $lbl }}</span>
                                                <input type="text" name="{{ $side }}_{{ $k }}" value="{{ old($side.'_'.$k, $prescription->{$side.'_'.$k}) }}" class="mt-0.5 w-full rounded border border-gray-300 px-1 py-1 text-center text-xs">
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @endforeach
                        </div>
                    </details>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-500">Notes internes</label>
                        <textarea name="notes" rows="2" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">{{ old('notes', $prescription->notes) }}</textarea>
                    </div>

                    <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">✓ Valider l'ordonnance</button>
                </form>
            </section>

            <section class="rounded-2xl border border-red-200 bg-red-50 p-5">
                <h2 class="mb-3 font-serif text-base font-bold text-red-900">Refuser l'ordonnance</h2>
                <form action="{{ route('admin.prescriptions.refuse', $prescription) }}" method="POST" class="space-y-3" onsubmit="return confirm('Confirmer le refus ?');">
                    @csrf @method('PATCH')
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-red-800">Motif du refus (obligatoire)</label>
                        <textarea name="refusal_reason" rows="2" required minlength="5" class="w-full rounded-xl border border-red-300 px-3 py-2 text-sm" placeholder="Ex: Document illisible, informations manquantes…">{{ old('refusal_reason') }}</textarea>
                    </div>
                    <button type="submit" class="rounded-xl bg-[#A33B36] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#8F302C]">Refuser l'ordonnance</button>
                </form>
            </section>
        @endif

        {{-- BANNIÈRE VALIDÉE --}}
        @if($prescription->status === 'validated')
                     <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    @if($prescription->status === 'validated')
                        <p class="text-sm text-emerald-800">✓ Validée par <strong>{{ $prescription->validatedBy?->name ?? '—' }}</strong> le {{ $prescription->validated_at?->format('d/m/Y à H:i') }}.</p>
                    @elseif($prescription->status === 'rejected')
                        <p class="text-sm text-[#8F302C]">✗ Refusée par <strong>{{ $prescription->refusedBy?->name ?? '—' }}</strong> le {{ $prescription->refused_at?->format('d/m/Y à H:i') }}.</p>
                        <p class="mt-1 text-sm italic text-gray-700">Motif : "{{ $prescription->refusal_reason }}"</p>
                    @else
                        <p class="text-sm text-amber-800">⏳ Cette ordonnance est en attente de traitement.</p>
                    @endif
                </div>

                {{-- Bouton de création de commande --}}
                <a href="{{ route('admin.orders.create', ['customer_id' => $prescription->customer_id, 'prescription_id' => $prescription->id]) }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-[#A33B36] px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#8F302C]">
                    🛒 Créer une commande
                </a>
            </div>
        </section>

        @endif

        {{-- BANNIÈRE REFUSÉE --}}
        @if($prescription->status === 'rejected')
            <section class="rounded-2xl bg-red-50 p-5 shadow-sm ring-1 ring-red-200">
                <p class="text-sm text-[#8F302C]">✗ Refusée par <strong>{{ $prescription->refusedBy?->name ?? '—' }}</strong> le {{ $prescription->refused_at?->format('d/m/Y à H:i') }}.</p>
                <p class="mt-1 text-sm italic text-gray-700">Motif : "{{ $prescription->refusal_reason }}"</p>
            </section>
        @endif
    </div>
</div>
@endsection
