<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Escrow extends Model
{
    protected $table = 'escrow';
    protected $primaryKey = 'escrow_id';
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'payment_id',
        'jumlah_ditahan',
        'deposit_ditahan',
        'status',
        'ditahan_at',
        'dilepas_at',
    ];

    protected function casts(): array
    {
        return [
            'ditahan_at' => 'datetime',
            'dilepas_at' => 'datetime',
            'jumlah_ditahan' => 'float',
            'deposit_ditahan' => 'float',
        ];
    }

    public function order() { return $this->belongsTo(Order::class, 'order_id', 'order_id'); }
}
