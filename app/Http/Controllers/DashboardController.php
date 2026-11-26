<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Models\Order;
use App\Models\PengajuanListing;
use App\Models\SupportTicket;
use App\Models\TradeInOffer;
use App\Services\LaporanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Dashboard tiap role: ADMIN (statistik platform) dan USER (ringkasan aktivitas pribadi). */
class DashboardController extends Controller
{
    public function index(Request $request, LaporanService $laporan)
    {
        return $request->user()->isAdmin() ? $this->admin($laporan) : $this->pengguna($request);
    }

    private function admin(LaporanService $laporan)
    {
        $selesai = DB::table('orders')->where('status', 'SELESAI');
        $stat = [
            'user' => DB::table('users')->join('roles', 'roles.role_id', '=', 'users.role_id')->where('roles.kode', 'USER')->count(),
            'listing' => DB::table('listings')->where('status', 'AKTIF')->count(),
            'order' => DB::table('orders')->count(),
            'selesai' => (clone $selesai)->count(),
            'gmv' => (float) (clone $selesai)->sum('total_bayar'),
            'pendapatan' => (float) (clone $selesai)->sum('biaya_layanan'),
            'escrow' => (float) DB::table('escrow')->where('status', 'DITAHAN')->selectRaw('COALESCE(SUM(jumlah_ditahan + deposit_ditahan), 0) as n')->value('n'),
            'tiket' => DB::table('support_tickets')->whereIn('status', ['TERBUKA', 'DIPROSES'])->count(),
            'penarikan' => DB::table('withdrawals')->where('status', 'DIPROSES')->count(),
            'sengketa' => DB::table('orders')->where('status', 'SENGKETA')->count(),
            'pengajuan' => DB::table('pengajuan_listing')->where('status', 'MENUNGGU')->count(),
        ];

        $perLayanan = DB::table('listings')->where('status', 'AKTIF')->selectRaw('tipe_layanan, COUNT(*) as n')->groupBy('tipe_layanan')->pluck('n', 'tipe_layanan');
        $bulanan = $laporan->perBulan()->pluck('total_dibayar', 'bulan')->map(fn ($v) => (float) $v);
        $terbaru = Order::ringkas()->orderByDesc('order_id')->limit(8)->get();
        $tiketBaru = SupportTicket::whereIn('status', ['TERBUKA', 'DIPROSES'])->orderByDesc('ticket_id')->limit(6)->get();

        return view('admin.dashboard', compact('stat', 'perLayanan', 'bulanan', 'terbaru', 'tiketBaru'));
    }

    private function pengguna(Request $request)
    {
        $user = $request->user();
        $uid = $user->user_id;

        $stat = [
            'saldo' => $user->saldo,
            'perlu_bayar' => Order::where('buyer_id', $uid)->where('status', 'MENUNGGU_PEMBAYARAN')->count(),
            'pembelian_aktif' => Order::where('buyer_id', $uid)->whereIn('status', ['DIBAYAR', 'MENUNGGU_SERAH_TERIMA', 'DIPERIKSA', 'BERJALAN'])->count(),
            'perlu_ditanggapi' => Order::where('seller_id', $uid)->where('status', 'DIBAYAR')->count(),
            'penjualan_aktif' => Order::where('seller_id', $uid)->whereIn('status', ['MENUNGGU_SERAH_TERIMA', 'DIPERIKSA', 'BERJALAN'])->count(),
            'listing_aktif' => $user->listings()->where('status', 'AKTIF')->count(),
            'listing_diajukan' => $user->listings()->where('status', 'DIAJUKAN')->count(),
            'tawaran_masuk' => TradeInOffer::where('status', 'MENUNGGU')->whereHas('listing', fn ($l) => $l->where('seller_id', $uid))->count(),
            'keranjang' => $user->cart->items()->count(),
        ];

        $terbaru = Order::ringkas()->where(fn ($w) => $w->where('buyer_id', $uid)->orWhere('seller_id', $uid))->orderByDesc('order_id')->limit(5)->get();
        $notif = Notifikasi::where('user_id', $uid)->orderByDesc('notif_id')->limit(5)->get();
        $ditolak = PengajuanListing::with('listing')->where('diajukan_oleh', $uid)->where('status', 'DITOLAK')->orderByDesc('pengajuan_id')->limit(3)->get();

        return view('dashboard.user', compact('stat', 'terbaru', 'notif', 'ditolak'));
    }
}
