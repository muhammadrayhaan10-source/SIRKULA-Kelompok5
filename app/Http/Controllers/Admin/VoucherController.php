<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VoucherController extends Controller
{
    public function index()
    {
        $voucher = Voucher::orderByDesc('voucher_id')->get();

        return view('admin.voucher', compact('voucher'));
    }

    private function rules(?int $id = null): array
    {
        return [
            'kode' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('vouchers', 'kode')->ignore($id, 'voucher_id')],
            'deskripsi' => 'nullable|string|max:255',
            'tipe_diskon' => 'required|in:PERSEN,NOMINAL',
            'nilai_diskon' => 'required|numeric|min:1',
            'maks_diskon' => 'nullable|numeric|min:0',
            'min_belanja' => 'required|numeric|min:0',
            'berlaku_untuk' => 'required|in:SEMUA,PRELOVED,TUKAR_TAMBAH,SEWA',
            'kuota' => 'required|integer|min:1',
            'mulai_berlaku' => 'required|date',
            'akhir_berlaku' => 'required|date|after:mulai_berlaku',
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        if ($data['tipe_diskon'] === 'PERSEN' && $data['nilai_diskon'] > 100) {
            return back()->withInput()->with('error', 'Diskon persen tidak boleh lebih dari 100');
        }
        $data['kode'] = strtoupper($data['kode']);
        Voucher::create($data + ['is_aktif' => true]);

        return back()->with('success', 'Voucher ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $voucher = Voucher::findOrFail($id);

        if ($request->has('toggle')) {
            $voucher->update(['is_aktif' => !$voucher->is_aktif]);

            return back()->with('success', 'Status voucher diubah.');
        }

        $data = $request->validate($this->rules($id));
        $data['kode'] = strtoupper($data['kode']);
        $voucher->update($data);

        return back()->with('success', 'Voucher diperbarui.');
    }

    public function destroy(int $id)
    {
        $voucher = Voucher::findOrFail($id);

        if ($voucher->usages()->exists()) {
            return back()->with('error', 'Voucher sudah dipakai, nonaktifkan saja.');
        }
        $voucher->delete();

        return back()->with('success', 'Voucher dihapus.');
    }
}
