<?php

namespace App\Http\Requests;

use App\Models\Listing;
use Illuminate\Foundation\Http\FormRequest;

class ListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // pada update, jenis layanan dikunci mengikuti data lama; pada tambah baru mengikuti input
        $tipe = $this->route('id')
            ? Listing::where('listing_id', $this->route('id'))->value('tipe_layanan')
            : $this->input('tipe_layanan');

        $rules = [
            'tipe_layanan' => ($this->route('id') ? 'sometimes' : 'required') . '|in:PRELOVED,TUKAR_TAMBAH,SEWA',
            'judul' => 'required|string|max:200',
            'category_id' => 'required|integer|exists:categories,category_id',
            'deskripsi' => 'nullable|string|max:3000',
            'kondisi' => 'required|in:SEPERTI_BARU,BAIK,CUKUP,PERLU_PERBAIKAN',
            'merek' => 'nullable|string|max:100',
            'safezone_id' => 'nullable|integer|exists:safezones,safezone_id',
            'stok' => 'required|integer|min:1|max:999',
            'aksi_simpan' => 'required|in:DRAFT,AJUKAN',
            'spesifikasi_teks' => 'nullable|string|max:2000',
            'foto' => 'nullable|array|max:5',
            'foto.*' => 'image|max:4096',
        ];

        if ($tipe === 'SEWA') {
            $rules += [
                'harga_sewa_per_hari' => 'required|numeric|min:1000|max:999999999',
                'deposit_sewa' => 'required|numeric|min:0|max:999999999',
                'min_durasi_hari' => 'nullable|integer|min:1|max:365',
                'max_durasi_hari' => 'nullable|integer|min:1|max:365|gte:min_durasi_hari',
            ];
        } else {
            $rules += ['harga' => 'required|numeric|min:1000|max:999999999'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'judul.required' => 'Judul barang wajib diisi.',
            'category_id.required' => 'Pilih kategori barang.',
            'harga.required' => 'Harga barang wajib diisi.',
            'harga.min' => 'Harga minimal Rp1.000.',
            'harga_sewa_per_hari.required' => 'Tarif sewa per hari wajib diisi untuk barang sewa.',
            'deposit_sewa.required' => 'Deposit sewa wajib diisi (isi 0 bila bebas deposit).',
            'max_durasi_hari.gte' => 'Durasi maksimal tidak boleh lebih kecil dari durasi minimal.',
            'foto.*.image' => 'Berkas foto harus berupa gambar.',
        ];
    }
}
