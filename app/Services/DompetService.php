<?php

namespace App\Services;

use App\Exceptions\BisnisException;
use App\Models\EwalletAccount;
use App\Models\Notifikasi;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;
use App\Support\Hitung;
use Illuminate\Support\Facades\DB;

/**
 * Seluruh perubahan saldo dompet SirkulaPay lewat satu pintu: mutasi().
 * Saldo diperbarui bersama pencatatan mutasi dalam satu transaksi database,
 * dengan baris dompet dikunci (lockForUpdate) agar aman dari balapan data.
 */
class DompetService
{
    public function mutasi(int $userId, string $tipe, string $arah, float $jumlah, string $keterangan, ?int $orderId = null): WalletTransaction
    {
        if ($jumlah <= 0) {
            throw new BisnisException('Jumlah mutasi harus lebih dari 0');
        }

        return DB::transaction(function () use ($userId, $tipe, $arah, $jumlah, $keterangan, $orderId) {
            $wallet = Wallet::where('user_id', $userId)->lockForUpdate()->firstOrFail();
            $saldo = (float) $wallet->saldo;

            if ($arah === 'KELUAR') {
                if ($saldo < $jumlah) {
                    throw new BisnisException('Saldo SirkulaPay tidak mencukupi');
                }
                $saldo -= $jumlah;
            } else {
                $saldo += $jumlah;
            }

            $wallet->update(['saldo' => $saldo]);

            return WalletTransaction::create([
                'wallet_id' => $wallet->wallet_id, 'order_id' => $orderId, 'tipe' => $tipe, 'arah' => $arah,
                'jumlah' => $jumlah, 'saldo_sesudah' => $saldo, 'keterangan' => $keterangan,
            ]);
        });
    }

    public function kredit(int $userId, string $tipe, float $jumlah, string $keterangan, ?int $orderId = null): WalletTransaction
    {
        return $this->mutasi($userId, $tipe, 'MASUK', $jumlah, $keterangan, $orderId);
    }

    public function debit(int $userId, string $tipe, float $jumlah, string $keterangan, ?int $orderId = null): WalletTransaction
    {
        return $this->mutasi($userId, $tipe, 'KELUAR', $jumlah, $keterangan, $orderId);
    }

    /** Pengguna mengajukan penarikan: saldo berkurang (jumlah + biaya admin), status DIPROSES. */
    public function ajukanPenarikan(User $user, int $ewalletId, float $jumlah): Withdrawal
    {
        if (!EwalletAccount::where('ewallet_id', $ewalletId)->where('user_id', $user->user_id)->exists()) {
            throw new BisnisException('Rekening e-wallet tidak ditemukan');
        }
        if ($jumlah < 10000) {
            throw new BisnisException('Penarikan minimal Rp10.000');
        }

        return DB::transaction(function () use ($user, $ewalletId, $jumlah) {
            $biaya = Hitung::biayaTarik();
            $wd = Withdrawal::create(['user_id' => $user->user_id, 'ewallet_id' => $ewalletId, 'jumlah' => $jumlah, 'biaya_admin' => $biaya]);
            $this->debit($user->user_id, 'PENARIKAN', $jumlah + $biaya, "Penarikan dana #{$wd->withdraw_id} (termasuk biaya admin)");

            return $wd;
        });
    }

    /**
     * Admin memproses penarikan (BERHASIL / GAGAL) atau pengguna membatalkannya (DIBATALKAN).
     * GAGAL & DIBATALKAN mengembalikan dana ke saldo.
     */
    public function prosesPenarikan(int $withdrawId, string $aksi, ?User $oleh = null): Withdrawal
    {
        if (!in_array($aksi, ['BERHASIL', 'GAGAL', 'DIBATALKAN'], true)) {
            throw new BisnisException('Aksi penarikan tidak valid');
        }

        return DB::transaction(function () use ($withdrawId, $aksi, $oleh) {
            $wd = Withdrawal::lockForUpdate()->find($withdrawId);
            if (!$wd) {
                throw new BisnisException('Data penarikan tidak ditemukan');
            }
            if ($wd->status !== 'DIPROSES') {
                throw new BisnisException('Penarikan ini sudah diproses');
            }

            $wd->update(['status' => $aksi, 'diproses_at' => now(), 'diproses_oleh' => $oleh?->user_id]);

            if ($aksi !== 'BERHASIL') {
                $this->kredit($wd->user_id, 'PENYESUAIAN', $wd->jumlah + $wd->biaya_admin, "Dana penarikan #{$wd->withdraw_id} dikembalikan (" . strtolower($aksi) . ')');
            }

            Notifikasi::kirim($wd->user_id,
                match ($aksi) { 'BERHASIL' => 'Penarikan dana berhasil', 'GAGAL' => 'Penarikan dana gagal', default => 'Penarikan dibatalkan' },
                "Penarikan #{$wd->withdraw_id} " . strtolower($aksi) . '.', 'PEMBAYARAN', $wd->withdraw_id);

            return $wd;
        });
    }
}
