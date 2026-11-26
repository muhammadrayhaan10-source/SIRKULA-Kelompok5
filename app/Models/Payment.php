<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $table = 'payments';
    protected $primaryKey = 'payment_id';
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'metode',
        'bank',
        'nomor_va',
        'qr_payload',
        'referensi_gateway',
        'jumlah',
        'status',
        'kedaluwarsa_at',
        'dibayar_at',
    ];

    protected function casts(): array
    {
        return [
            'kedaluwarsa_at' => 'datetime',
            'dibayar_at' => 'datetime',
            'jumlah' => 'float',
        ];
    }

    public function order() { return $this->belongsTo(Order::class, 'order_id', 'order_id'); }
}
