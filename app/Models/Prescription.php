<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prescription extends Model
{
    protected $fillable = [
        'customer_id', 'appointment_id', 'file_key', 'original_name', 'mime_type', 'size',
        'status', 'validated_by', 'validated_at', 'refused_by', 'refused_at', 'refusal_reason',
        'notes', 'doctor_name', 'prescription_date',
        'od_sph', 'od_cyl', 'od_axis', 'od_add', 'od_eip', 'od_ii',
        'og_sph', 'og_cyl', 'og_axis', 'og_add', 'og_eip', 'og_ii',
        'lens_type',
    ];

    protected $casts = [
        'validated_at'      => 'datetime',
        'refused_at'        => 'datetime',
        'prescription_date' => 'date',
        'size'              => 'int',
    ];

    public function customer()    { return $this->belongsTo(Customer::class); }
    public function appointment() { return $this->belongsTo(Appointment::class); }
    public function validatedBy() { return $this->belongsTo(User::class, 'validated_by'); }
    public function refusedBy()   { return $this->belongsTo(User::class, 'refused_by'); }

    // MAPPING DES STATUTS (Base de données -> Français)
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending'   => 'En attente',
            'validated' => 'Validée',
            'rejected'  => 'Refusée',
            default     => ucfirst($this->status ?? 'inconnu'),
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'pending'   => 'bg-amber-50 text-amber-800 ring-amber-200',
            'validated' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
            'rejected'  => 'bg-[#FCEDEC] text-[#8F302C] ring-[#EBC7C4]',
            default     => 'bg-gray-50 text-gray-700 ring-gray-200',
        };
    }

    public function isPdf(): bool { return $this->mime_type === 'application/pdf'; }
    public function isImage(): bool { return str_starts_with($this->mime_type ?? '', 'image/'); }

    public function getFileSizeForHumansAttribute(): string
    {
        $bytes = (int) $this->size;
        if ($bytes < 1024) return $bytes . ' o';
        if ($bytes < 1048576) return round($bytes / 1024) . ' Ko';
        return round($bytes / 1048576, 1) . ' Mo';
    }
}
