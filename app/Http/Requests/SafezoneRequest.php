<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SafezoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_lokasi' => 'required|string|max:150',
            'jenis' => 'required|in:FOODCOURT,TAMAN,MALL,KAMPUS,LAINNYA',
            'alamat' => 'required|string|max:255',
            'kota' => 'required|string|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'jam_buka' => 'nullable|date_format:H:i',
            'jam_tutup' => 'nullable|date_format:H:i|after:jam_buka',
        ];
    }

    public function messages(): array
    {
        return [
            'nama_lokasi.required' => 'Nama lokasi SafeZone wajib diisi.',
            'jenis.in' => 'Jenis SafeZone tidak dikenal.',
            'jam_tutup.after' => 'Jam tutup harus setelah jam buka.',
        ];
    }
}
