<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    protected $table = 'cart_items';
    protected $primaryKey = 'cart_item_id';
    public $timestamps = false;

    protected $fillable = [
        'cart_id',
        'listing_id',
        'jumlah',
        'tgl_sewa_mulai',
        'tgl_sewa_selesai',
        'offer_id',
    ];

    protected function casts(): array
    {
        return [
            'tgl_sewa_mulai' => 'date:Y-m-d',
            'tgl_sewa_selesai' => 'date:Y-m-d',
        ];
    }

    public function cart() { return $this->belongsTo(Cart::class, 'cart_id', 'cart_id'); }
    public function listing() { return $this->belongsTo(Listing::class, 'listing_id', 'listing_id'); }
    public function offer() { return $this->belongsTo(TradeInOffer::class, 'offer_id', 'offer_id'); }

    // ---- accessor turunan (menggantikan view_keranjang) ----
    public function getTipeLayananAttribute(): string { return $this->listing->tipe_layanan; }
    public function getJudulAttribute(): string { return $this->listing->judul; }
    public function getSellerIdAttribute(): int { return $this->listing->seller_id; }
    public function getHargaAttribute(): float { return (float) $this->listing->harga; }
    public function getHargaSewaPerHariAttribute(): float { return (float) $this->listing->harga_sewa_per_hari; }
    public function getStatusListingAttribute(): string { return $this->listing->status; }
    public function getNamaPenjualAttribute(): ?string { return $this->listing->seller?->nama; }
    public function getGambarUtamaAttribute(): ?string { return $this->listing->images->first()?->url_gambar; }
    public function getNamaBarangTukarAttribute(): ?string { return $this->offer?->nama_barang_tukar; }
    public function getEstimasiNilaiAttribute(): float { return (float) ($this->offer?->estimasi_nilai ?? 0); }
    public function getDurasiHariAttribute(): ?int
    {
        return $this->listing->tipe_layanan === 'SEWA' && $this->tgl_sewa_mulai
            ? \App\Support\Hitung::durasi($this->tgl_sewa_mulai, $this->tgl_sewa_selesai) : null;
    }
    public function getSubtotalItemAttribute(): float
    {
        return $this->durasi_hari !== null
            ? $this->harga_sewa_per_hari * $this->durasi_hari * $this->jumlah
            : $this->harga * $this->jumlah;
    }
    public function getDepositItemAttribute(): float
    {
        return $this->listing->tipe_layanan === 'SEWA' ? (float) $this->listing->deposit_sewa * $this->jumlah : 0;
    }
}
