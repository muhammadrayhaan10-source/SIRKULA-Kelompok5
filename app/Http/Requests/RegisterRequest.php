<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => 'required|string|max:100',
            'email' => 'required|string|email|max:150|unique:users,email',
            'no_whatsapp' => ['required', 'string', 'max:20', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/', 'unique:users,no_whatsapp'],
            'kota' => 'required|string|max:100',
            'password' => 'required|string|min:8|confirmed',
            'setuju' => 'accepted',
        ];
    }

    public function messages(): array
    {
        return [
            'no_whatsapp.regex' => 'Nomor WhatsApp tidak valid (contoh: 081234567890).',
            'setuju.accepted' => 'Anda harus menyetujui Syarat & Ketentuan.',
        ];
    }
}
