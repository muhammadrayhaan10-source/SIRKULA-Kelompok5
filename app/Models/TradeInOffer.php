<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TradeInOffer extends Model
{
    protected $table = 'trade_in_offers';
    protected $primaryKey = 'offer_id';
    public $timestamps = false;

    protected $fillable = [
        'listing_id',
        'buyer_id',
        'nama_barang_tukar',
        'deskripsi_barang',
        'kondisi_barang',
        'foto_barang',
        'estimasi_nilai',
        'selisih_bayar',
        'catatan_penjual',
        'status',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
            'estimasi_nilai' => 'float',
            'selisih_bayar' => 'float',
        ];
    }

    public function listing() { return $this->belongsTo(Listing::class, 'listing_id', 'listing_id'); }
    public function buyer() { return $this->belongsTo(User::class, 'buyer_id', 'user_id'); }

    public function getJudulListingAttribute(): ?string { return $this->listing?->judul; }
    public function getHargaListingAttribute(): float { return (float) ($this->listing?->harga ?? 0); }
    public function getSellerIdAttribute(): ?int { return $this->listing?->seller_id; }
    public function getTipeLayananAttribute(): ?string { return $this->listing?->tipe_layanan; }
    public function getNamaPembeliAttribute(): ?string { return $this->buyer?->nama; }
    public function getNamaPenjualAttribute(): ?string { return $this->listing?->seller?->nama; }
    public function getGambarListingAttribute(): ?string { return $this->listing?->images->first()?->url_gambar; }
}
