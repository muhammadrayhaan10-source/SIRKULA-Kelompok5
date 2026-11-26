<?php

namespace App\Http\Controllers;

use App\Exceptions\BisnisException;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

abstract class Controller
{
    /** Pesan ramah dari error database. */
    protected function pesanDb(QueryException $e): string
    {
        $state = $e->errorInfo[0] ?? '';

        if (in_array($state, ['23000', '23503', '23505'], true)) {
            return 'Data tidak dapat diproses karena bentrok / masih dipakai oleh data lain.';
        }

        report($e);

        return 'Terjadi kesalahan pada database. Silakan coba lagi.';
    }

    /**
     * Jalankan operasi dalam transaksi database. Pelanggaran aturan bisnis (BisnisException)
     * ditampilkan apa adanya ke pengguna dan seluruh perubahan dibatalkan (rollback).
     */
    protected function aksi(Closure $fn, string $sukses, ?string $ke = null)
    {
        try {
            DB::transaction($fn);
        } catch (BisnisException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (QueryException $e) {
            return back()->withInput()->with('error', $this->pesanDb($e));
        }

        return ($ke ? redirect($ke) : back())->with('success', $sukses);
    }
}
