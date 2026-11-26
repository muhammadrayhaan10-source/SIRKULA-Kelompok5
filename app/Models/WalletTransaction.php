<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    protected $table = 'wallet_transactions';
    protected $primaryKey = 'wtrx_id';
    public $timestamps = false;

    protected $fillable = [
        'wallet_id',
        'order_id',
        'tipe',
        'arah',
        'jumlah',
        'saldo_sesudah',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'float',
            'saldo_sesudah' => 'float',
        ];
    }

    public function order() { return $this->belongsTo(Order::class, 'order_id', 'order_id'); }
    public function getKodeOrderAttribute(): ?string { return $this->order?->kode_order; }
}
