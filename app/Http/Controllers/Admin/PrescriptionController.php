<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PrescriptionController extends Controller
{
    public function index(Request $request)
    {
        $query = Prescription::with(['customer', 'appointment'])->latest('created_at');

        $status = $request->input('status', 'pending');
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('original_name', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($qC) use ($search) {
                      $qC->where('last_name', 'like', "%{$search}%")
                         ->orWhere('first_name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        $prescriptions = $query->paginate(15)->withQueryString();

        $counters = [
            'pending'   => Prescription::where('status', 'pending')->count(),
            'validated' => Prescription::where('status', 'validated')->count(),
            'rejected'  => Prescription::where('status', 'rejected')->count(),
            'all'       => Prescription::count(),
        ];

        return view('admin.prescriptions.index', compact('prescriptions', 'counters', 'status'));
    }

    public function show(Prescription $prescription)
    {
        $prescription->load(['customer', 'appointment', 'validatedBy', 'refusedBy']);
        return view('admin.prescriptions.show', compact('prescription'));
    }

    // AFFICHAGE DU FICHIER DIRECTEMENT DANS LE NAVIGATEUR (équipe uniquement)
    public function file(Prescription $prescription)
    {
        // Disque privé en priorité ; "public" seulement pour les anciens fichiers pas encore migrés
        // (commande : php artisan prescriptions:make-private).
        $disk = collect(['local', 'public'])
            ->first(fn ($d) => $prescription->file_key && Storage::disk($d)->exists($prescription->file_key));

        abort_unless($disk, 404, 'Fichier introuvable sur le serveur.');

        // Storage::response() échappe correctement le nom du fichier dans l'en-tête HTTP.
        return Storage::disk($disk)->response(
            $prescription->file_key,
            $prescription->original_name,
            [
                'Content-Type'           => $prescription->mime_type ?: 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control'          => 'private, no-store',
            ],
            'inline'
        );
    }

    public function validatePrescription(Request $request, Prescription $prescription)
    {
        if ($prescription->status === 'validated') {
            return back()->with('error', 'Cette ordonnance est déjà validée.');
        }

        // On valide en string pour accepter "+0.75", "-1.00", etc.
        $data = $request->validate([
            'doctor_name'       => ['nullable', 'string', 'max:255'],
            'prescription_date' => ['nullable', 'date', 'before_or_equal:today'],
            'lens_type'         => ['nullable', 'string', 'max:100'],
            'od_sph' => ['nullable', 'string', 'max:20'], 'od_cyl' => ['nullable', 'string', 'max:20'],
            'od_axis' => ['nullable', 'string', 'max:20'], 'od_add' => ['nullable', 'string', 'max:20'],
            'od_eip' => ['nullable', 'string', 'max:20'], 'od_ii' => ['nullable', 'string', 'max:20'],
            'og_sph' => ['nullable', 'string', 'max:20'], 'og_cyl' => ['nullable', 'string', 'max:20'],
            'og_axis' => ['nullable', 'string', 'max:20'], 'og_add' => ['nullable', 'string', 'max:20'],
            'og_eip' => ['nullable', 'string', 'max:20'], 'og_ii' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $prescription->update(array_merge($data, [
            'status'       => 'validated', // Utilisation du statut de la BDD
            'validated_by' => Auth::id(),
            'validated_at' => now(),
        ]));

        return redirect()->route('admin.prescriptions.show', $prescription)->with('success', 'Ordonnance validée avec succès.');
    }

    public function refuse(Request $request, Prescription $prescription)
    {
        if ($prescription->status === 'rejected') {
            return back()->with('error', 'Cette ordonnance est déjà refusée.');
        }

        $data = $request->validate([
            'refusal_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'refusal_reason.required' => 'Un motif de refus est obligatoire.',
            'refusal_reason.min'      => 'Soyez plus précis dans le motif (5 caractères minimum).',
        ]);

        $prescription->update([
            'status'         => 'rejected', // Utilisation du statut de la BDD
            'refused_by'     => Auth::id(),
            'refused_at'     => now(),
            'refusal_reason' => $data['refusal_reason'],
        ]);

        return redirect()->route('admin.prescriptions.show', $prescription)->with('success', 'Ordonnance refusée.');
    }
}
