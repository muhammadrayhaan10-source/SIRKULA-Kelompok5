<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifications';
    protected $primaryKey = 'notif_id';
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'judul',
        'isi',
        'tipe',
        'referensi_id',
        'is_dibaca',
    ];

    protected function casts(): array
    {
        return [
            'is_dibaca' => 'boolean',
        ];
    }

    /** Kirim notifikasi ke pengguna (dipakai semua service, menggantikan SP sp_kirim_notifikasi). */
    public static function kirim(int $userId, string $judul, string $isi, string $tipe = 'SISTEM', ?int $ref = null): self
    {
        return self::create(['user_id' => $userId, 'judul' => $judul, 'isi' => mb_substr($isi, 0, 255), 'tipe' => $tipe, 'referensi_id' => $ref]);
    }
}
