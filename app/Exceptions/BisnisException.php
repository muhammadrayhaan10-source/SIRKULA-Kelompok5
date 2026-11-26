<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Pelanggaran aturan bisnis (mis. saldo tidak cukup, stok habis, status tidak sesuai).
 * Pesannya ditampilkan langsung ke pengguna oleh Controller::aksi().
 */
class BisnisException extends RuntimeException
{
}
