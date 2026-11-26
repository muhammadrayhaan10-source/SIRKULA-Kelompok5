<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $table = 'order_items';
    protected $primaryKey = 'order_item_id';
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'listing_id',
        'tipe_layanan',
        'harga_satuan',
        'jumlah',
        'tgl_sewa_mulai',
        'tgl_sewa_selesai',
        'durasi_hari',
        'deposit',
        'offer_id',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'harga_satuan' => 'float',
            'deposit' => 'float',
            'subtotal' => 'float',
            'tgl_sewa_mulai' => 'date:Y-m-d',
            'tgl_sewa_selesai' => 'date:Y-m-d',
        ];
    }

    public function order() { return $this->belongsTo(Order::class, 'order_id', 'order_id'); }
    public function listing() { return $this->belongsTo(Listing::class, 'listing_id', 'listing_id'); }
    public function offer() { return $this->belongsTo(TradeInOffer::class, 'offer_id', 'offer_id'); }
    public function rentalReturn() { return $this->hasOne(RentalReturn::class, 'order_item_id', 'order_item_id'); }
}
