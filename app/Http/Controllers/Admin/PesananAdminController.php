<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class PesananAdminController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $q = trim((string) $request->query('q', ''));

        $pesanan = Order::ringkas()
            ->when($status, fn ($w) => $w->where('status', $status))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('kode_order', 'ilike', "%{$q}%")->orWhereHas('items.listing', fn ($l) => $l->where('judul', 'ilike', "%{$q}%"))))
            ->orderByDesc('order_id')->paginate(12)->withQueryString();

        return view('admin.pesanan', compact('pesanan', 'status', 'q'));
    }
}
