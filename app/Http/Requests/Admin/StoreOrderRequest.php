<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'customer_id' => 'required|exists:customers,id',
            'prescription_id' => 'nullable|exists:prescriptions,id', 
            'frame_reference' => 'nullable|string|max:255',
            'appointment_id' => 'nullable|exists:appointments,id',
            'frame_price' => 'required_unless:is_pfc,1|nullable|numeric|min:0',
            'lens_price' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'insurance_id' => 'nullable|exists:insurances,id',
            'deposit_amount' => 'nullable|numeric|min:0',
            'delivery_date' => 'nullable|date|after_or_equal:today',
            'frame_product_id' => 'nullable|exists:products,id',

            // Ordonnance
            'doctor_name' => 'nullable|string',
            'prescription_date' => 'nullable|date',
            'od_sph' => 'nullable|string', 'od_cyl' => 'nullable|string', 'od_axis' => 'nullable|string', 'od_add' => 'nullable|string', 'od_eip' => 'nullable|string', 'od_ii' => 'nullable|string',
            'og_sph' => 'nullable|string', 'og_cyl' => 'nullable|string', 'og_axis' => 'nullable|string', 'og_add' => 'nullable|string', 'og_eip' => 'nullable|string', 'og_ii' => 'nullable|string',
            'lens_type' => 'nullable|string',
        ];
    }
}
