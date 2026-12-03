<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Prescription;
use App\Models\Appointment; // <-- L'IMPORT MANQUANT
use App\Http\Requests\Admin\StoreOrderRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function apiCustomers(Request $request)
    {
        $q = $request->input('q');
        $id = $request->input('id');
        $query = Customer::query();
        if ($id) {
            $query->where('id', $id);
        } elseif ($q) {
            $query->where(function($c) use ($q) {
                $c->where('last_name', 'like', "%{$q}%")
                  ->orWhere('first_name', 'like', "%{$q}%")
                  ->orWhere('phone', 'like', "%{$q}%");
            });
        } else {
            return response()->json([]);
        }
        return response()->json($query->limit(10)->get());
    }

    public function index(Request $request)
    {
        $query = Order::with('customer')->latest();
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                  ->orWhereHas('customer', fn($c) => $c->where('last_name', 'like', "%{$search}%")
                                                      ->orWhere('first_name', 'like', "%{$search}%")
                                                      ->orWhere('phone', 'like', "%{$search}%"));
            });
        }
        if ($request->filled('date_from')) $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->filled('date_to')) $query->whereDate('created_at', '<=', $request->date_to);
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        } else {
            $query->where('status', 'en_cours');
        }
        $orders = $query->paginate(15)->withQueryString();
        $counters = [
            'en_cours' => Order::where('status', 'en_cours')->count(),
            'livraison' => Order::where('status', 'livraison_en_cours')->count(),
            'livre' => Order::where('status', 'livre_paye')->count(),
        ];
        return view('admin.orders.index', compact('orders', 'counters'));
    }

    public function create(Request $request)
    {
        $customers = Customer::orderBy('last_name')->get();
        $products = Product::orderByRaw('CASE WHEN stock > 0 THEN 0 ELSE 1 END')->orderBy('name')->get();
        $selectedCustomerId = $request->query('customer_id');
        $selectedProductId = $request->query('product_id');
        $selectedPrescriptionId = $request->query('prescription_id');
        $appointmentId = $request->query('appointment_id');

        $selectedProduct = null;
        if ($selectedProductId) {
            $selectedProduct = Product::find($selectedProductId);
        }
        $selectedPrescription = null;
        if ($selectedPrescriptionId) {
            $selectedPrescription = Prescription::find($selectedPrescriptionId);
        } elseif ($appointmentId) {
            $appointment = Appointment::find($appointmentId);
            $selectedPrescription = $appointment?->prescription;
        }

        return view('admin.orders.create', compact(
            'customers', 'products', 'selectedCustomerId',
            'selectedProduct', 'selectedPrescription', 'appointmentId'
        ));
    }

    public function store(StoreOrderRequest $request)
    {
        DB::transaction(function () use ($request) {
            $data = $request->validated();
            $isPfc = $request->has('is_pfc');

            if (!empty($data['prescription_id'])) {
                $prescription = Prescription::find($data['prescription_id']);
                $prescription->update([
                    'doctor_name' => $data['doctor_name'] ?? $prescription->doctor_name,
                    'prescription_date' => $data['prescription_date'] ?? $prescription->prescription_date,
                    'od_sph' => $data['od_sph'] ?? null, 'od_cyl' => $data['od_cyl'] ?? null, 'od_axis' => $data['od_axis'] ?? null, 'od_add' => $data['od_add'] ?? null, 'od_eip' => $data['od_eip'] ?? null, 'od_ii' => $data['od_ii'] ?? null,
                    'og_sph' => $data['og_sph'] ?? null, 'og_cyl' => $data['og_cyl'] ?? null, 'og_axis' => $data['og_axis'] ?? null, 'og_add' => $data['og_add'] ?? null, 'og_eip' => $data['og_eip'] ?? null, 'og_ii' => $data['og_ii'] ?? null,
                    'lens_type' => $data['lens_type'] ?? null,
                    'status' => 'validated',
                    'validated_by' => Auth::id(),
                    'validated_at' => now(),
                ]);
            } else {
                $prescription = Prescription::create([
                    'customer_id' => $data['customer_id'],
                    'file_key' => 'manual', 'original_name' => 'Saisie manuelle', 'mime_type' => 'text/plain', 'size' => 0,
                    'status' => 'validated', 'validated_by' => Auth::id(), 'validated_at' => now(),
                    'doctor_name' => $data['doctor_name'] ?? null, 'prescription_date' => $data['prescription_date'] ?? null,
                    'od_sph' => $data['od_sph'] ?? null, 'od_cyl' => $data['od_cyl'] ?? null, 'od_axis' => $data['od_axis'] ?? null, 'od_add' => $data['od_add'] ?? null, 'od_eip' => $data['od_eip'] ?? null, 'od_ii' => $data['od_ii'] ?? null,
                    'og_sph' => $data['og_sph'] ?? null, 'og_cyl' => $data['og_cyl'] ?? null, 'og_axis' => $data['og_axis'] ?? null, 'og_add' => $data['og_add'] ?? null, 'og_eip' => $data['og_eip'] ?? null, 'og_ii' => $data['og_ii'] ?? null,
                    'lens_type' => $data['lens_type'] ?? null,
                ]);
            }

            $framePrice = $data['frame_price'] ?? 0;
            $frameReference = $data['frame_reference'] ?? null;
            $frameProductId = null;

            if (!$isPfc && !empty($data['frame_product_id'])) {
                $product = Product::find($data['frame_product_id']);
                if ($product && $product->stock > 0) {
                    $product->decrement('stock', 1);
                    $framePrice = $product->price;
                    $frameReference = $product->reference . ' · ' . $product->name;
                    $frameProductId = $product->id;
                } elseif ($product) {
                    $framePrice = $product->price;
                    $frameReference = $product->reference . ' · ' . $product->name . ' (Rupture - sur commande)';
                    $frameProductId = $product->id;
                }
            }

            if ($isPfc) $framePrice = 0;

            $total = $framePrice + ($data['lens_price'] ?? 0);
            $netToPay = $total - ($data['discount'] ?? 0);
            $remaining = $netToPay - ($data['deposit_amount'] ?? 0);

            $order = Order::create([
                'customer_id' => $data['customer_id'],
                'prescription_id' => $prescription->id,
                'reference' => 'CMD-' . strtoupper(Str::random(8)),
                'status' => 'en_cours',
                'is_pfc' => $isPfc,
                'frame_product_id' => $frameProductId,
                'frame_reference' => $frameReference,
                'frame_price' => $framePrice,
                'lens_price' => $data['lens_price'],
                'total_amount' => $total,
                'discount' => $data['discount'] ?? 0,
                'insurance_id' => $data['insurance_id'] ?? null,
                'net_to_pay' => $netToPay,
                'deposit_amount' => $data['deposit_amount'] ?? 0,
                'remaining_amount' => $remaining,
                'delivery_date' => $data['delivery_date'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $order->statusHistory()->create([
                'to_status' => 'en_cours', 'changed_by' => Auth::id(), 'note' => 'Création de la commande.', 'visible_to_client' => true
            ]);

            // Si on vient d'un RDV, on le marque comme terminé
            if (!empty($data['appointment_id'])) {
                $appointment = Appointment::find($data['appointment_id']);
                if ($appointment && $appointment->status !== 'termine') {
                    $appointment->update(['status' => 'termine']);
                    $appointment->comment = ($appointment->comment ? $appointment->comment . "\n" : '') . 'Commande ' . $order->reference . ' créée.';
                    $appointment->save();
                }
            }
        });

        return redirect()->route('admin.orders.index')->with('success', 'Commande enregistrée avec succès.');
    }

    public function edit(Order $order)
    {
        $order->load('prescription');
        $customers = Customer::orderBy('last_name')->get();
        $products = Product::all();
        return view('admin.orders.edit', compact('order', 'customers', 'products'));
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'frame_reference' => 'nullable|string',
            'frame_price' => 'nullable|numeric|min:0',
            'lens_price' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'insurance_id' => 'nullable|exists:insurances,id',
            'deposit_amount' => 'nullable|numeric|min:0',
            'delivery_date' => 'nullable|date|after_or_equal:today',
            'lens_type' => 'nullable|string',
        ]);

        $framePrice = $request->has('is_pfc') ? 0 : ($data['frame_price'] ?? 0);
        $total = $framePrice + $data['lens_price'];
        $netToPay = $total - ($data['discount'] ?? 0);
        $remaining = $netToPay - ($data['deposit_amount'] ?? 0);

        $order->update([
            'customer_id' => $data['customer_id'],
            'is_pfc' => $request->has('is_pfc'),
            'frame_reference' => $data['frame_reference'],
            'frame_price' => $framePrice,
            'lens_price' => $data['lens_price'],
            'total_amount' => $total,
            'discount' => $data['discount'] ?? 0,
            'net_to_pay' => $netToPay,
            'deposit_amount' => $data['deposit_amount'] ?? 0,
            'remaining_amount' => $remaining,
            'delivery_date' => $data['delivery_date'],
            'insurance_id' => $data['insurance_id'],
        ]);

        if ($order->prescription) {
            $order->prescription->update([
                'doctor_name' => $request->doctor_name,
                'prescription_date' => $request->prescription_date,
                'od_sph' => $request->od_sph, 'od_cyl' => $request->od_cyl, 'od_axis' => $request->od_axis, 'od_add' => $request->od_add, 'od_eip' => $request->od_eip, 'od_ii' => $request->od_ii,
                'og_sph' => $request->og_sph, 'og_cyl' => $request->og_cyl, 'og_axis' => $request->og_axis, 'og_add' => $request->og_add, 'og_eip' => $request->og_eip, 'og_ii' => $request->og_ii,
                'lens_type' => $data['lens_type'],
            ]);
        }

        return redirect()->route('admin.orders.show', $order)->with('success', 'Commande modifiée avec succès.');
    }

    public function show(Order $order)
    {
        $order->load(['customer', 'prescription', 'statusHistory.user', 'insurance', 'frameProduct']);
        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate(['status' => 'required|in:en_cours,livraison_en_cours,livre_paye,annulee']);

        DB::transaction(function () use ($request, $order) {
            $oldStatus = $order->status;
            $updateData = ['status' => $request->status];

            if ($request->status === 'annulee' && $oldStatus !== 'annulee' && $order->frame_product_id) {
                Product::find($order->frame_product_id)->increment('stock', 1);
            }
            if ($request->status === 'livre_paye') {
                $updateData['remaining_amount'] = 0;
                $updateData['deposit_amount'] = $order->net_to_pay;
            }

            $order->update($updateData);
            $order->statusHistory()->create([
                'from_status' => $oldStatus, 'to_status' => $request->status,
                'changed_by' => Auth::id(), 'note' => 'Mise à jour statut.', 'visible_to_client' => true
            ]);
        });

        return redirect()->route('admin.orders.index', ['status' => $request->status])->with('success', 'Statut mis à jour.');
    }
}
