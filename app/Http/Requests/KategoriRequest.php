<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // pembatasan akses dilakukan middleware role:ADMIN pada route
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'nama_kategori' => ['required', 'string', 'max:100', Rule::unique('categories', 'nama_kategori')->ignore($id, 'category_id')],
            'parent_id' => ['nullable', 'integer', 'exists:categories,category_id', Rule::notIn([$id])],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.unique' => 'Nama kategori sudah dipakai, gunakan nama lain.',
            'parent_id.not_in' => 'Kategori tidak boleh menjadi induk dirinya sendiri.',
        ];
    }
}
