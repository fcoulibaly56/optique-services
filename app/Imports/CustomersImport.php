<?php

namespace App\Imports;

use App\Models\Customer;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

 class CustomersImport implements ToModel, WithHeadingRow
{
    public function model(array $row): Model|array|null {
        $phone = PhoneNumber::normalize((string) ($row['telephone'] ?? ''));

        // Ligne ignorée si le numéro est invalide ou si le client existe déjà
        if (! $phone || Customer::where('phone', $phone)->exists()) {
            return null;
        }

        return new Customer([
            'first_name' => $row['prenom'],
            'last_name' => $row['nom'],
            'phone' => $phone,
            'email' => $row['email'] ?? null,
            'profession' => $row['profession'] ?? null,
            'address' => $row['adresse'] ?? null,
        ]);
    }
}
