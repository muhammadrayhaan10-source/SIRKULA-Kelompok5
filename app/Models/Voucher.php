<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $table = 'vouchers';
    protected $primaryKey = 'voucher_id';
    public $timestamps = false;

    protected $fillable = [
        'kode',
        'deskripsi',
        'tipe_diskon',
        'nilai_diskon',
        'maks_diskon',
        'min_belanja',
        'berlaku_untuk',
        'kuota',
        'terpakai',
        'mulai_berlaku',
        'akhir_berlaku',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
            'mulai_berlaku' => 'datetime',
            'akhir_berlaku' => 'datetime',
            'nilai_diskon' => 'float',
            'maks_diskon' => 'float',
            'min_belanja' => 'float',
        ];
    }

    public function usages() { return $this->hasMany(VoucherUsage::class, 'voucher_id', 'voucher_id'); }
}
