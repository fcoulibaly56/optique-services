<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAppointmentStatusRequest;
use App\Models\Appointment;
use App\Models\Prescription;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Appointment::with(['customer', 'product', 'prescription'])
            ->latest('requested_at');

        // 1. Recherche
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                  ->orWhere('guest_name', 'like', "%{$search}%")
                  ->orWhere('guest_phone', 'like', "%{$search}%")
                  ->orWhere('frame_name', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($qC) use ($search) {
                      $qC->where('last_name', 'like', "%{$search}%")
                         ->orWhere('first_name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        // 2. Filtre Statut
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // 3. Filtre Date
        if ($request->filled('date')) {
            $query->whereDate('requested_at', $request->input('date'));
        }

        // 4. Filtres intelligents (Onglets)
        switch ($request->input('filter')) {
            case 'with_prescription':
                $query->whereHas('prescription');
                break;
            case 'pending_prescription':
                $query->whereHas('prescription', fn ($q) => $q->where('status', 'pending'));
                break;
            case 'with_frame':
                $query->where(function ($q) {
                    $q->whereNotNull('product_id')
                      ->orWhereNotNull('frame_name');
                });
                break;
        }

        $appointments = $query->paginate(15)->withQueryString();

        // 5. Compteurs pour les onglets
        $counters = [
            'today'                 => Appointment::whereDate('requested_at', now()->toDateString())->count(),
            'pending'               => Appointment::where('status', 'en_attente')->count(),
            'confirmed'             => Appointment::where('status', 'confirme')->count(),
            'pending_prescriptions' => Prescription::where('status', 'pending')->count(),
            'with_frame'            => Appointment::where(function ($q) {
                $q->whereNotNull('product_id')->orWhereNotNull('frame_name');
            })->count(),
        ];

        return view('admin.appointments.index', compact('appointments', 'counters'));
    }

    public function show(Appointment $appointment)
    {
        $appointment->load(['customer', 'product', 'prescription']);
        return view('admin.appointments.show', compact('appointment'));
    }

    public function updateStatus(UpdateAppointmentStatusRequest $request, Appointment $appointment)
    {
        if ($appointment->status === 'termine') {
            return back()->with('error', 'Ce rendez-vous est terminé et ne peut plus être modifié.');
        }

        $data = [
            'status'      => $request->status,
            'proposed_at' => $request->proposed_at ?? $appointment->proposed_at,
            'comment'     => $request->comment ?? $appointment->comment,
        ];

        if (in_array($request->status, ['confirme', 'deplace', 'annule'])) {
            $data['client_notified_at'] = null;
        }

        $appointment->update($data);

        return redirect()->route('admin.appointments.index')->with('success', 'Rendez-vous mis à jour.');
    }
}
