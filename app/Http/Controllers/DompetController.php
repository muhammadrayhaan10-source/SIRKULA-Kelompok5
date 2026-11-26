<?php

namespace App\Http\Controllers;

use App\Models\EwalletAccount;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;
use App\Services\DompetService;
use App\Support\Hitung;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DompetController extends Controller
{
    public function __construct(private DompetService $dompet)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $saldo = $user->saldo;
        $biayaTarik = Hitung::biayaTarik();
        $mutasi = WalletTransaction::with('order')->where('wallet_id', $user->wallet->wallet_id)->orderByDesc('wtrx_id')->paginate(10);
        $rekening = EwalletAccount::where('user_id', $user->user_id)->orderByDesc('is_default')->get();
        $penarikan = Withdrawal::with(['ewallet', 'user'])->where('user_id', $user->user_id)->orderByDesc('withdraw_id')->limit(10)->get();

        return view('dompet.index', compact('saldo', 'biayaTarik', 'mutasi', 'rekening', 'penarikan'));
    }

    public function rekeningStore(Request $request)
    {
        $uid = $request->user()->user_id;
        $data = $request->validate([
            'provider' => 'required|in:GOPAY,OVO,DANA,SHOPEEPAY,LINKAJA',
            'nomor_ewallet' => ['required', 'string', 'regex:/^[0-9]{8,20}$/'],
            'atas_nama' => 'required|string|max:100',
        ]);

        if (EwalletAccount::where('user_id', $uid)->where('provider', $data['provider'])->where('nomor_ewallet', $data['nomor_ewallet'])->exists()) {
            return back()->withInput()->with('error', 'Rekening e-wallet tersebut sudah terdaftar.');
        }

        EwalletAccount::create($data + ['user_id' => $uid, 'is_default' => !EwalletAccount::where('user_id', $uid)->exists()]);

        return back()->with('success', 'Rekening e-wallet ditambahkan.');
    }

    public function rekeningDestroy(Request $request, int $id)
    {
        $akun = EwalletAccount::where('user_id', $request->user()->user_id)->findOrFail($id);

        if (DB::table('withdrawals')->where('ewallet_id', $id)->exists()) {
            return back()->with('error', 'Rekening sudah dipakai untuk penarikan dan tidak dapat dihapus.');
        }
        $akun->delete();

        return back()->with('success', 'Rekening dihapus.');
    }

    public function tarik(Request $request)
    {
        $data = $request->validate(['ewallet_id' => 'required|integer', 'jumlah' => 'required|numeric|min:10000|max:999999999']);

        return $this->aksi(fn () => $this->dompet->ajukanPenarikan($request->user(), (int) $data['ewallet_id'], (float) $data['jumlah']),
            'Permintaan penarikan dikirim dan sedang diproses admin.');
    }

    public function batalTarik(Request $request, int $id)
    {
        abort_unless(Withdrawal::where('withdraw_id', $id)->where('user_id', $request->user()->user_id)->exists(), 404);

        return $this->aksi(fn () => $this->dompet->prosesPenarikan($id, 'DIBATALKAN', $request->user()), 'Penarikan dibatalkan, dana dikembalikan ke saldo.');
    }
}
