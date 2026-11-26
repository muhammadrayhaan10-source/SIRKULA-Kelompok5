<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LaporanService;
use Illuminate\Http\Request;

/** Laporan / rekap transaksi selesai dengan Query Builder (join, groupBy, agregat). */
class LaporanController extends Controller
{
    public function index(Request $request, LaporanService $svc)
    {
        $v = $request->validate(['dari' => 'nullable|date', 'sampai' => 'nullable|date|after_or_equal:dari']);
        $dari = $v['dari'] ?? now()->startOfMonth()->toDateString();
        $sampai = $v['sampai'] ?? now()->toDateString();

        $laporan = $svc->perLayanan($dari, $sampai);
        $perKategori = $svc->perKategori($dari, $sampai);
        $topPenjual = $svc->topPenjual($dari, $sampai);

        return view('admin.laporan', compact('laporan', 'perKategori', 'topPenjual', 'dari', 'sampai'));
    }
}
