<?php

namespace App\Http\Controllers;

use App\Services\TukarTambahService;
use Illuminate\Http\Request;

class TawarController extends Controller
{
    public function __construct(private TukarTambahService $svc)
    {
    }

    /** Pembeli mengajukan penawaran tukar tambah. */
    public function store(Request $request, int $id)
    {
        $data = $request->validate([
            'nama_barang_tukar' => 'required|string|max:200',
            'deskripsi_barang' => 'nullable|string|max:1000',
            'kondisi_barang' => 'required|in:SEPERTI_BARU,BAIK,CUKUP,PERLU_PERBAIKAN',
            'estimasi_nilai' => 'required|numeric|min:1|max:999999999',
            'foto_barang' => 'nullable|image|max:3072',
        ]);

        if ($request->hasFile('foto_barang')) {
            $nama = 'tukar-' . $request->user()->user_id . '-' . time() . '.' . $request->file('foto_barang')->extension();
            $request->file('foto_barang')->move(public_path('uploads/tukar'), $nama);
            $data['foto_barang'] = 'uploads/tukar/' . $nama;
        } else {
            unset($data['foto_barang']);
        }

        return $this->aksi(fn () => $this->svc->ajukan($request->user(), $id, $data), 'Penawaran tukar tambah terkirim. Tunggu tanggapan penjual.');
    }

    /** Penjual menerima / menolak penawaran. */
    public function tanggapi(Request $request, int $id)
    {
        $data = $request->validate(['terima' => 'required|in:0,1', 'catatan_penjual' => 'nullable|string|max:255']);

        return $this->aksi(fn () => $this->svc->tanggapi($request->user(), $id, (bool) $data['terima'], $data['catatan_penjual'] ?? null),
            $data['terima'] ? 'Penawaran diterima. Pembeli dapat melanjutkan ke keranjang.' : 'Penawaran ditolak.');
    }

    public function batal(Request $request, int $id)
    {
        return $this->aksi(fn () => $this->svc->batal($request->user(), $id), 'Penawaran dibatalkan.');
    }
}
