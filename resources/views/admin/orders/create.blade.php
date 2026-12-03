@extends('layouts.admin')
@section('content')
<div class="py-6 px-4 bg-[#F9F8F6] min-h-screen" x-data="orderForm({
    selectedCustomerId: '{{ $selectedCustomerId }}',
    selectedProduct: {{ $selectedProduct ? $selectedProduct->toJson() : 'null' }},
    prescription: {{ $selectedPrescription ? $selectedPrescription->toJson() : 'null' }}
})">
    <div class="max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-serif font-bold text-gray-800">Nouvelle Commande</h1>
            <a href="{{ route('admin.orders.index') }}" class="text-gray-500 hover:text-[#A33B36] text-sm">&larr; Retour</a>
        </div>

        <!-- On utilise une classe dynamique : si pas d'ordonnance, le formulaire prend toute la largeur -->
        <div class="grid grid-cols-1 gap-6" :class="prescriptionId ? 'lg:grid-cols-3' : 'lg:grid-cols-1'">

            <!-- Colonne Formulaire -->
            <div :class="prescriptionId ? 'lg:col-span-2' : 'lg:col-span-1'">
                <form action="{{ route('admin.orders.store') }}" method="POST" class="bg-white shadow-md rounded-xl p-6">
                    @csrf
                    <input type="hidden" name="appointment_id" value="{{ $appointmentId ?? '' }}">
                    <input type="hidden" name="prescription_id" x-model="prescriptionId">

                    <!-- Client -->
                    <div class="mb-6 relative">
                        <label class="block text-sm font-medium mb-1">Client</label>
                        <input type="text" x-model="customerSearch" @input.debounce.300ms="fetchCustomers" placeholder="Rechercher par nom ou téléphone..." class="w-full rounded-md border-gray-300 text-sm focus:ring-[#A33B36] focus:border-[#A33B36]" autocomplete="off">
                        <input type="hidden" name="customer_id" x-model="selectedCustomerId" required>

                        <div x-show="customerResults.length > 0" class="absolute z-20 w-full bg-white border border-gray-200 rounded-md shadow-lg mt-1 max-h-48 overflow-y-auto" style="display: none;">
                            <template x-for="c in customerResults" :key="c.id">
                                <div @click="selectCustomer(c)" class="p-2 hover:bg-gray-50 cursor-pointer border-b last:border-0 text-sm">
                                    <span class="font-bold" x-text="c.last_name + ' ' + c.first_name"></span>
                                    <span class="text-gray-500 text-xs" x-text="'(' + c.phone + ')'"></span>
                                </div>
                            </template>
                        </div>
                        <p x-show="selectedCustomerName" class="mt-1 text-sm font-semibold text-[#A33B36]" x-text="'Client : ' + selectedCustomerName"></p>
                    </div>

                    <!-- Ordonnance -->
                    <h3 class="text-lg font-semibold mb-2 border-b pb-1">Ordonnance</h3>
                    <div class="grid grid-cols-2 gap-4 mb-6 text-sm">
                        <input type="date" name="prescription_date" x-model="prescription.prescription_date" class="rounded-md border-gray-300">
                        <input type="text" name="doctor_name" placeholder="Médecin" x-model="prescription.doctor_name" class="rounded-md border-gray-300">

                        <div class="col-span-2 mt-2">
                            <p class="font-medium text-xs text-gray-500 mb-1">Œil Droit (OD)</p>
                            <div class="grid grid-cols-6 gap-1">
                                <input type="text" name="od_sph" placeholder="SPH" x-model="prescription.od_sph" class="rounded-md border-gray-300 text-xs p-2 text-center">
                                <input type="text" name="od_cyl" placeholder="CYL" x-model="prescription.od_cyl" class="rounded-md border-gray-300 text-xs p-2 text-center">
                                <input type="text" name="od_axis" placeholder="AXE" x-model="prescription.od_axis" class="rounded-md border-gray-300 text-xs p-2 text-center">
                                <input type="text" name="od_add" placeholder="ADD" x-model="prescription.od_add" class="rounded-md border-gray-300 text-xs p-2 text-center">
                                <input type="text" name="od_eip" placeholder="EIP" x-model="prescription.od_eip" class="rounded-md border-gray-300 text-xs p-2 text-center">
                                <input type="text" name="od_ii" placeholder="II" x-model="prescription.od_ii" class="rounded-md border-gray-300 text-xs p-2 text-center">
                            </div>
                        </div>
                        <div class="col-span-2">
                            <p class="font-medium text-xs text-gray-500 mb-1">Œil Gauche (OG)</p>
                            <div class="grid grid-cols-6 gap-1">
                                <input type="text" name="og_sph" placeholder="SPH" x-model="prescription.og_sph" class="rounded-md border-gray-300 text-xs p-2 text-center">
                                <input type="text" name="og_cyl" placeholder="CYL" x-model="prescription.og_cyl" class="rounded-md border-gray-300 text-xs p-2 text-center">
                                <input type="text" name="og_axis" placeholder="AXE" x-model="prescription.og_axis" class="rounded-md border-gray-300 text-xs p-2 text-center">
                                <input type="text" name="og_add" placeholder="ADD" x-model="prescription.og_add" class="rounded-md border-gray-300 text-xs p-2 text-center">
                                <input type="text" name="og_eip" placeholder="EIP" x-model="prescription.og_eip" class="rounded-md border-gray-300 text-xs p-2 text-center">
                                <input type="text" name="og_ii" placeholder="II" x-model="prescription.og_ii" class="rounded-md border-gray-300 text-xs p-2 text-center">
                            </div>
                        </div>
                        <div class="col-span-2">
                            <input type="text" name="lens_type" placeholder="Type de verres" x-model="prescription.lens_type" class="w-full rounded-md border-gray-300 text-sm">
                        </div>
                    </div>

                    <!-- Facturation -->
                    <h3 class="text-lg font-semibold mb-2 border-b pb-1">Facturation</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div class="space-y-3 relative">
                            <label class="flex items-center gap-2 bg-gray-50 p-2 rounded border border-gray-200 cursor-pointer">
                                <input type="checkbox" name="is_pfc" value="1" x-model="isPfc" @change="if(isPfc) clearProduct()" class="rounded text-[#A33B36] focus:ring-[#A33B36]">
                                <span class="text-sm font-medium text-gray-800">P.F.C (Monture fournie par le client)</span>
                            </label>

                            <div>
                                <label class="text-sm text-gray-600">Monture (Scanner ou taper la réf.)</label>
                                <input type="text" x-model="search" @input.debounce.300ms="fetchProducts" :disabled="isPfc" placeholder="Ex: MT-001..." class="w-full rounded-md border-gray-300 text-sm disabled:bg-gray-100 focus:ring-[#A33B36] focus:border-[#A33B36]" autocomplete="off">
                                <input type="hidden" name="frame_product_id" x-model="frame_product_id">
                                <input type="hidden" name="frame_reference" x-model="frame_reference">

                                <div x-show="results.length > 0" class="absolute z-20 w-full bg-white border border-gray-200 rounded-md shadow-lg mt-1 max-h-60 overflow-y-auto" style="display: none;">
                                    <template x-for="product in results" :key="product.id">
                                        <div @click="selectProduct(product)" class="p-3 hover:bg-gray-50 cursor-pointer border-b last:border-0">
                                            <div class="font-medium text-sm text-gray-900" x-text="product.reference || product.name"></div>
                                            <div class="text-xs text-gray-500">
                                                <span x-text="product.name"></span> -
                                                <span class="font-bold" :class="product.stock > 0 ? 'text-green-600' : 'text-red-600'" x-text="'Stock: ' + product.stock"></span> -
                                                <span x-text="new Intl.NumberFormat('fr-FR').format(product.price) + ' FCFA'"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="text-sm text-gray-600">Prix Monture</label>
                                    <input type="number" name="frame_price" x-model.number="frame_price" :disabled="isPfc" class="w-full rounded-md border-gray-300 text-sm disabled:bg-gray-100">
                                </div>
                                <div>
                                    <label class="text-sm text-gray-600">Prix Verre</label>
                                    <input type="number" name="lens_price" x-model.number="lens_price" class="w-full rounded-md border-gray-300 text-sm">
                                </div>
                            </div>

                            <div>
                                <label class="text-sm text-gray-600">Assurance</label>
                                <select name="insurance_id" class="w-full rounded-md border-gray-300 text-sm">
                                    <option value="">Aucune</option>
                                    @foreach(\App\Models\Insurance::all() as $i) <option value="{{ $i->id }}">{{ $i->name }}</option> @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="bg-gray-50 p-4 rounded-lg h-fit border border-gray-200 shadow-inner">
                            <h3 class="text-sm font-bold text-gray-800 mb-3 uppercase tracking-wider">Résumé Financier</h3>
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between"><span>Total :</span><span x-text="formatMoney(total)"></span></div>
                                <div class="flex justify-between items-center">
                                    <span>Remise :</span>
                                    <input type="number" name="discount" x-model.number="discount" class="w-24 text-right rounded-md border-gray-300 text-sm">
                                </div>
                                <div class="flex justify-between font-bold text-[#A33B36] border-t pt-2"><span>Net à payer :</span><span x-text="formatMoney(netToPay)"></span></div>
                                <div class="flex justify-between items-center border-t pt-2 mt-2">
                                    <span>Acompte :</span>
                                    <input type="number" name="deposit_amount" x-model.number="deposit" class="w-24 text-right rounded-md border-gray-300 text-sm">
                                </div>
                                <div class="flex justify-between font-bold text-red-600 text-lg mt-2"><span>Reste :</span><span x-text="formatMoney(remaining)"></span></div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date de Livraison prévue</label>
                        <input type="date" name="delivery_date" class="w-full md:w-1/2 rounded-md border-gray-300 text-sm">
                    </div>

                    <div class="flex justify-end pt-4 border-t border-gray-200">
                        <button type="submit" class="bg-[#A33B36] text-white px-8 py-3 rounded-md font-bold text-lg hover:bg-opacity-90 w-full md:w-auto shadow-md">Enregistrer la Commande</button>
                    </div>
                </form>
            </div>

            <!-- Aperçu Ordonnance (s'affiche uniquement si prescriptionId existe) -->
            <div class="lg:col-span-1" x-show="prescriptionId" style="display: none;">
                <div class="bg-white shadow-md rounded-xl p-4 sticky top-6">
                    <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2">📄 Aperçu de l'ordonnance</h3>
                    <div class="w-full h-[600px] bg-gray-100 rounded-lg overflow-hidden border border-gray-200">
                        <iframe :src="'/admin/prescriptions/' + prescriptionId + '/file'" class="w-full h-full" title="Ordonnance"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function orderForm(initData) {
        return {
            frame_price: 0, lens_price: 0, discount: 0, deposit: 0, isPfc: false,
            search: '', results: [], frame_product_id: '', frame_reference: '',

            customerSearch: '',
            customerResults: [],
            selectedCustomerId: initData.selectedCustomerId || '',
            selectedCustomerName: '',

            prescriptionId: initData.prescription?.id || '',
            prescription: initData.prescription || {
                prescription_date: '', doctor_name: '', lens_type: '',
                od_sph: '', od_cyl: '', od_axis: '', od_add: '', od_eip: '', od_ii: '',
                og_sph: '', og_cyl: '', og_axis: '', og_add: '', og_eip: '', og_ii: ''
            },

            init() {
                if (this.selectedCustomerId) {
                    this.fetchCustomerById(this.selectedCustomerId);
                }
                if (initData.selectedProduct) {
                    this.selectProduct(initData.selectedProduct);
                }
            },

            get total() { return (this.isPfc ? 0 : Number(this.frame_price || 0)) + Number(this.lens_price || 0); },
            get netToPay() { return this.total - Number(this.discount || 0); },
            get remaining() { return this.netToPay - Number(this.deposit || 0); },
            formatMoney(value) { return new Intl.NumberFormat('fr-FR').format(value) + ' FCFA'; },

            async fetchCustomers() {
                if (this.customerSearch.length < 2) { this.customerResults = []; return; }
                try {
                    const response = await fetch(`{{ route('admin.api.customers') }}?q=${this.customerSearch}`);
                    this.customerResults = await response.json();
                } catch (e) { console.error("Erreur client", e); }
            },
            selectCustomer(c) {
                this.selectedCustomerId = c.id;
                this.selectedCustomerName = `${c.last_name} ${c.first_name} (${c.phone})`;
                this.customerSearch = '';
                this.customerResults = [];
            },
            async fetchCustomerById(id) {
                try {
                    const res = await fetch(`{{ route('admin.api.customers') }}?id=${id}`);
                    const data = await res.json();
                    if (data.length > 0) {
                        this.selectedCustomerName = `${data[0].last_name} ${data[0].first_name} (${data[0].phone})`;
                    }
                } catch(e) {}
            },

            async fetchProducts() {
                if (this.search.length < 2) { this.results = []; return; }
                try {
                    const response = await fetch(`{{ route('admin.products.search-api') }}?q=${this.search}`);
                    this.results = await response.json();
                } catch (e) { console.error("Erreur produit", e); }
            },
            selectProduct(product) {
                this.search = product.reference || product.name;
                this.frame_reference = product.reference || product.name;
                this.frame_product_id = product.id;
                this.frame_price = parseFloat(product.price);
                this.results = [];
            },
            clearProduct() {
                this.search = ''; this.frame_product_id = ''; this.frame_reference = ''; this.frame_price = 0; this.results = [];
            }
        }
    }
</script>
@endsection
