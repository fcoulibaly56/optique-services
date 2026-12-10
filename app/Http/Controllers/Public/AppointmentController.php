<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Prescription;
use App\Models\Product;
use App\Support\PhoneNumber;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function create(Request $request)
    {
        $selectedProduct = null;
        if ($request->filled('product_id')) {
            $selectedProduct = Product::where('is_visible', true)->find($request->input('product_id'));
        }

        return view('public.appointment', compact('selectedProduct'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'motive'       => ['required', 'string', 'max:50'],
            'date'         => ['required', 'date', 'after_or_equal:today'],
            'time'         => ['required', Rule::in(config('shop.appointment_slots'))],
            'name'         => ['required', 'string', 'max:255'],
            'phone'        => ['required', 'string', 'max:20'],
            'email'        => ['nullable', 'email', 'max:255'],
            'product_id'   => ['nullable', 'integer', 'exists:products,id'],
            'frame_name'   => ['nullable', 'string', 'max:255'],
            'prescription' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'consent'      => ['accepted'],
        ], [
            'required'            => 'Ce champ est obligatoire.',
            'date.date'           => "La date n'est pas valide.",
            'date.after_or_equal' => "Choisissez une date à partir d'aujourd'hui.",
            'time.in'             => 'Choisissez un créneau valide.',
            'email.email'         => "L'adresse e-mail n'est pas valide.",
            'consent.accepted'    => 'Veuillez cocher la case pour que nous puissions vous recontacter.',
            'product_id.exists'   => 'La monture sélectionnée est introuvable.',
            'prescription.file'   => "Le fichier n'a pas pu être téléchargé.",
            'prescription.mimes'  => "L'ordonnance doit être une image (JPG/PNG) ou un PDF.",
            'prescription.max'    => "L'ordonnance ne doit pas dépasser 5 Mo.",
            'max'                 => 'Ce champ est trop long.',
        ]);

        $phone = PhoneNumber::normalize($validated['phone']);
        if (! $phone) {
            return back()->withErrors(['phone' => 'Entrez un numéro malien valide (8 chiffres).'])->withInput();
        }

        $date = Carbon::parse($validated['date']);

        if ($date->isSunday()) {
            return back()->withErrors(['date' => 'Le magasin est fermé le dimanche. Choisissez un autre jour.'])->withInput();
        }

        if ($date->isSaturday() && ! in_array($validated['time'], config('shop.saturday_slots'), true)) {
            return back()->withErrors(['time' => "Le samedi, le magasin ferme à 14h. Choisissez un créneau plus tôt."])->withInput();
        }

        $requestedAt = Carbon::parse($validated['date'] . ' ' . $validated['time']);
        if ($requestedAt->isPast()) {
            return back()->withErrors(['time' => 'Ce créneau est déjà passé. Choisissez un autre horaire.'])->withInput();
        }

        // Split du nom complet
        $fullName  = trim($validated['name']);
        $nameParts = preg_split('/\s+/', $fullName, 2) ?: [$fullName];
        $firstName = $nameParts[0] ?? $fullName;
        $lastName  = $nameParts[1] ?? '';

        $customer = Customer::firstOrCreate(
            ['phone' => $phone],
            [
                'first_name' => $firstName,
                'last_name'  => $lastName,
                'email'      => $validated['email'] ?? null,
            ]
        );

        // Construire le commentaire interne
        $comment = null;
        if (!empty($validated['frame_name'])) {
            $comment = 'Monture souhaitée : ' . $validated['frame_name'];
        }

        $appointment = Appointment::create([
            'reference'    => 'RDV-' . strtoupper(Str::random(6)),
            'frame_name' => $validated['frame_name'] ?? null,
            'motive'       => match ($validated['motive']) {
                'examen'   => 'eye_exam',
                'essayage' => 'frame_try_on',
                'retrait'  => 'pick_up',
                default    => 'other',
            },
            'requested_at' => $requestedAt,
            'customer_id'  => $customer->id,
            'product_id'   => $validated['product_id'] ?? null,
            'guest_name'   => $fullName,
            'guest_phone'  => $phone,
            'guest_email'  => $validated['email'] ?? null,
            'status'       => 'en_attente', // statut du RDV (≠ ordonnance, qui reste 'pending')
            'comment'      => $comment,
        ]);

        // Stocker l'ordonnance si fournie
        if ($request->hasFile('prescription') && $request->file('prescription')->isValid()) {
            $file = $request->file('prescription');
            // Données de santé : disque privé (storage/app/private), jamais accessible par URL directe.
            // Le fichier n'est lisible que via la route admin.prescriptions.file (réservée à l'équipe).
            $path = $file->store('prescriptions', 'local');

            Prescription::create([
                'customer_id'       => $customer->id,
                'appointment_id'    => $appointment->id,
                'file_key'          => $path,
                'original_name'     => $file->getClientOriginalName(),
                'mime_type'         => $file->getMimeType(),
                'size'              => $file->getSize(),
                'status'            => 'pending',
                'prescription_date' => $requestedAt->toDateString(),
                'notes'             => 'Ordonnance téléversée via le formulaire public de RDV.',
            ]);
        }

        $hasAccount = $customer->user_id !== null;

        return redirect()->route('appointment.create')->with([
            'success'               => 'Votre demande de rendez-vous a bien été enregistrée.',
            'appointment_reference' => $appointment->reference,
            'appointment_phone'     => $phone,
            'has_account'           => $hasAccount,
        ]);
    }
}
