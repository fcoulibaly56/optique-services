<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $fillable = [
        'customer_id',
        'product_id',
        'frame_name',
        'reference',
        'motive',
        'requested_at',
        'proposed_at',
        'client_notified_at',
        'duration_minutes',
        'status',
        'comment',
        'guest_name',
        'guest_phone',
        'guest_email',
        'created_by',
    ];

    protected $casts = [
        'requested_at'       => 'datetime',
        'proposed_at'        => 'datetime',
        'client_notified_at' => 'datetime',
    ];

    public function customer()    { return $this->belongsTo(Customer::class); }
    public function product()     { return $this->belongsTo(Product::class); }
    public function prescription() { return $this->hasOne(Prescription::class, 'appointment_id'); }

    public function getMotiveLabelAttribute(): string
    {
        return match ($this->motive) {
            'eye_exam'     => 'Examen de la vue',
            'frame_try_on' => 'Essayage de monture',
            'pick_up'      => 'Retrait de commande',
            'other'        => 'Autre',
            default        => ucfirst($this->motive ?? ''),
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'en_attente' => 'En attente',
            'confirme'   => 'Confirmé',
            'termine'    => 'Terminé',
            'annule'     => 'Annulé',
            'deplace'    => 'Déplacé',
            default      => ucfirst($this->status ?? ''),
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'en_attente' => 'bg-amber-50 text-amber-800 ring-amber-200',
            'confirme'   => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
            'termine'    => 'bg-blue-50 text-blue-800 ring-blue-200',
            'annule'     => 'bg-[#FCEDEC] text-[#8F302C] ring-[#EBC7C4]',
            'deplace'    => 'bg-purple-50 text-purple-800 ring-purple-200',
            default      => 'bg-gray-50 text-gray-700 ring-gray-200',
        };
    }

    /**
     * Nom complet du client (fiche Customer en priorité, sinon guest).
     */
    public function getDisplayNameAttribute(): string
    {
        if ($this->customer && ($this->customer->first_name || $this->customer->last_name)) {
            return $this->customer->full_name;
        }
        return $this->guest_name ?: '—';
    }

    public function getDisplayPhoneAttribute(): string
    {
        return $this->customer?->phone ?: $this->guest_phone ?: '—';
    }

    /**
     * Nom de la monture choisie (Product ou frame_name).
     */
    public function getFrameDisplayAttribute(): ?string
    {
        if ($this->product) {
            return $this->product->reference
                ? "{$this->product->reference} · {$this->product->name}"
                : $this->product->name;
        }
        return $this->frame_name;
    }

    public function hasFrame(): bool
    {
        return $this->product_id !== null || ! empty($this->frame_name);
    }

    public function hasPrescription(): bool
    {
        return $this->prescription()->exists();
    }
}
