<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RentalReturn extends Model
{
    protected $table = 'rental_returns';
    protected $primaryKey = 'return_id';
    public $timestamps = false;

    protected $fillable = [
        'order_item_id',
        'listing_id',
        'dikonfirmasi_oleh',
        'jatuh_tempo',
        'dikembalikan_at',
        'hari_terlambat',
        'denda',
        'kondisi_kembali',
        'deposit_dikembalikan',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jatuh_tempo' => 'date:Y-m-d',
            'dikembalikan_at' => 'datetime',
            'denda' => 'float',
            'deposit_dikembalikan' => 'float',
        ];
    }

    public function orderItem() { return $this->belongsTo(OrderItem::class, 'order_item_id', 'order_item_id'); }
    public function listing() { return $this->belongsTo(Listing::class, 'listing_id', 'listing_id'); }
}
