@extends('layouts.admin')

@section('title', 'Dossier Client')

@section('content')
<div class="py-6 px-4 sm:px-6 lg:px-8 bg-[#F9F8F6] min-h-screen">
    <div class="mb-6">
        <a href="{{ route('admin.customers.index') }}" class="text-gray-500 hover:text-[#A33B36] text-sm mb-2 block">&larr; Retour aux clients</a>
        <h1 class="text-2xl font-serif font-bold text-gray-800">{{ $customer->last_name }} {{ $customer->first_name }}</h1>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Infos Client -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 h-fit">
            <h2 class="font-bold text-gray-800 border-b pb-2 mb-4">Informations</h2>
            <div class="space-y-3 text-sm">
                <p><span class="text-gray-500 block">Téléphone</span> <strong>{{ $customer->phone }}</strong></p>
                <p><span class="text-gray-500 block">Email</span>
                    {{ ($customer->email && !str_ends_with($customer->email, '@optique.local')) ? $customer->email : '-' }}
                </p>
                <p><span class="text-gray-500 block">Adresse</span> {{ $customer->address ?? '-' }}</p>
                <p><span class="text-gray-500 block">Profession</span> {{ $customer->profession ?? '-' }}</p>
            </div>

            <!-- Accès à l'espace client -->
            @php($clientAccess = $customer->user)
            <div class="mt-6 border-t pt-4">
                <h3 class="font-bold text-gray-800 text-sm mb-2">Espace client</h3>

                @if(session('temporary_password'))
                    {{-- Donnée flash : visible sur cette page uniquement, plus jamais ensuite. --}}
                    <div class="mb-3 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm" role="alert">
                        <p class="font-semibold text-amber-900">Mot de passe provisoire (affiché une seule fois) :</p>
                        <p class="my-2 select-all rounded bg-white px-3 py-2 text-center font-mono text-lg tracking-widest text-gray-900">{{ session('temporary_password') }}</p>
                        <p class="text-amber-900">Remettez-le au client avec son numéro <strong>{{ $customer->phone }}</strong>. Il devra le changer à sa première connexion sur <strong>{{ route('login.phone') }}</strong>.</p>
                    </div>
                @endif

                @if($clientAccess)
                    <p class="text-sm text-gray-600 mb-3">
                        Accès actif
                        @if($clientAccess->must_change_password)
                            <span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">mot de passe provisoire</span>
                        @endif
                    </p>
                @else
                    <p class="text-sm text-gray-600 mb-3">Le client n’a pas encore d’accès à son espace.</p>
                @endif

                <form method="POST" action="{{ route('admin.customers.access', $customer) }}"
                      onsubmit="return confirm('{{ $clientAccess ? 'Réinitialiser l’accès ? L’ancien mot de passe du client ne fonctionnera plus.' : 'Créer l’accès client et générer un mot de passe provisoire ?' }}')">
                    @csrf
                    <button type="submit" class="w-full rounded-md bg-[#A33B36] px-3 py-2 text-sm font-semibold text-white hover:bg-[#8C312C]">
                        {{ $clientAccess ? 'Réinitialiser l’accès client' : 'Créer l’accès client' }}
                    </button>
                </form>
            </div>
        </div>

        <div class="lg:col-span-2 space-y-6">
            <!-- Historique Commandes -->
            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                <h2 class="font-bold text-gray-800 border-b pb-2 mb-4">Historique des Commandes</h2>
                @forelse($customer->orders as $order)
                    <div class="flex justify-between items-center py-3 border-b last:border-0 text-sm">
                        <div>
                            <p class="font-medium text-gray-900">{{ $order->reference }}</p>
                            <p class="text-gray-500 text-xs">{{ $order->created_at->format('d/m/Y') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-medium">{{ number_format($order->total_amount, 0, ',', ' ') }} FCFA</p>
                            <a href="{{ route('admin.orders.show', $order) }}" class="text-[#A33B36] text-xs hover:underline">Voir</a>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">Aucune commande.</p>
                @endforelse
            </div>

            <!-- Historique Rendez-vous -->
            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                <h2 class="font-bold text-gray-800 border-b pb-2 mb-4">Historique des Rendez-vous</h2>
                @forelse($customer->appointments as $appointment)
                    <div class="flex justify-between items-center py-3 border-b last:border-0 text-sm">
                        <div>
                            <p class="font-medium text-gray-900">{{ $appointment->motive_label }}</p>
                            <p class="text-gray-500 text-xs">{{ $appointment->requested_at->format('d/m/Y à H:i') }}</p>
                        </div>
                        <div class="text-right">
                            <span class="px-2 py-1 text-xs rounded-full
                                @if($appointment->status == 'confirme') bg-green-100 text-green-800
                                @elseif($appointment->status == 'termine') bg-blue-100 text-blue-800
                                @elseif($appointment->status == 'annule') bg-red-100 text-red-800
                                @elseif($appointment->status == 'deplace') bg-purple-100 text-purple-800
                                @else bg-yellow-100 text-yellow-800 @endif">
                                {{ $appointment->status_label }}
                            </span>
                            <br>
                            <a href="{{ route('admin.appointments.show', $appointment) }}" class="text-[#A33B36] text-xs hover:underline mt-1 inline-block">Voir</a>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">Aucun rendez-vous.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
