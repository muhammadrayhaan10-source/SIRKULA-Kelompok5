<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $table = 'orders';
    protected $primaryKey = 'order_id';

    protected $fillable = [
        'kode_order',
        'buyer_id',
        'seller_id',
        'voucher_id',
        'subtotal',
        'potongan_tukar_tambah',
        'total_deposit',
        'diskon_voucher',
        'biaya_layanan',
        'total_bayar',
        'safezone_id',
        'jadwal_serah_terima',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jadwal_serah_terima' => 'datetime',
            'subtotal' => 'float',
            'potongan_tukar_tambah' => 'float',
            'total_deposit' => 'float',
            'diskon_voucher' => 'float',
            'biaya_layanan' => 'float',
            'total_bayar' => 'float',
        ];
    }

    public function buyer() { return $this->belongsTo(User::class, 'buyer_id', 'user_id'); }
    public function seller() { return $this->belongsTo(User::class, 'seller_id', 'user_id'); }
    public function voucher() { return $this->belongsTo(Voucher::class, 'voucher_id', 'voucher_id'); }
    public function items() { return $this->hasMany(OrderItem::class, 'order_id', 'order_id'); }
    public function payments() { return $this->hasMany(Payment::class, 'order_id', 'order_id'); }
    public function escrow() { return $this->hasOne(Escrow::class, 'order_id', 'order_id'); }
    public function handover() { return $this->hasOne(Handover::class, 'order_id', 'order_id')->where('jenis', 'SERAH_TERIMA'); }
    public function safezone() { return $this->belongsTo(Safezone::class, 'safezone_id', 'safezone_id'); }
    public function reviews() { return $this->hasMany(Review::class, 'order_id', 'order_id'); }

    /** Scope: relasi untuk daftar riwayat (mencegah N+1). */
    public function scopeRingkas($q) { return $q->with(['buyer', 'seller', 'items.listing.images', 'payments', 'safezone']); }

    // ---- accessor ringkasan (menggantikan view_order_ringkas) ----
    public function getNamaPembeliAttribute(): ?string { return $this->buyer?->nama; }
    public function getNamaPenjualAttribute(): ?string { return $this->seller?->nama; }
    public function getTipeLayananAttribute(): ?string { return $this->items->first()?->tipe_layanan; }
    public function getJudulBarangAttribute(): ?string { return $this->items->first()?->listing?->judul; }
    public function getJumlahItemAttribute(): int { return $this->items->count(); }
    public function getGambarUtamaAttribute(): ?string { return $this->items->first()?->listing?->images->first()?->url_gambar; }
    public function getStatusPembayaranAttribute(): ?string { return $this->payments->sortByDesc('payment_id')->first()?->status; }
    public function getNamaSafezoneAttribute(): ?string { return $this->safezone?->nama_lokasi; }
}
