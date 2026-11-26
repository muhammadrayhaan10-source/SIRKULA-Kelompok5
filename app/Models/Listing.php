<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Listing extends Model
{
    protected $table = 'listings';
    protected $primaryKey = 'listing_id';

    protected $fillable = [
        'seller_id',
        'category_id',
        'tipe_layanan',
        'judul',
        'deskripsi',
        'spesifikasi',
        'kondisi',
        'merek',
        'harga',
        'harga_sewa_per_hari',
        'deposit_sewa',
        'min_durasi_hari',
        'max_durasi_hari',
        'terima_tukar_tambah',
        'stok',
        'safezone_id',
        'status',
        'jumlah_dilihat',
    ];

    protected function casts(): array
    {
        return [
            'spesifikasi' => 'array',
            'terima_tukar_tambah' => 'boolean',
            'harga' => 'float',
            'harga_sewa_per_hari' => 'float',
            'deposit_sewa' => 'float',
        ];
    }

    public function seller() { return $this->belongsTo(User::class, 'seller_id', 'user_id'); }
    public function category() { return $this->belongsTo(Category::class, 'category_id', 'category_id'); }
    public function safezone() { return $this->belongsTo(Safezone::class, 'safezone_id', 'safezone_id'); }
    public function images() { return $this->hasMany(ListingImage::class, 'listing_id', 'listing_id')->orderByDesc('is_utama')->orderBy('urutan'); }
    public function offers() { return $this->hasMany(TradeInOffer::class, 'listing_id', 'listing_id'); }
    public function orderItems() { return $this->hasMany(OrderItem::class, 'listing_id', 'listing_id'); }
    public function pengajuan() { return $this->hasMany(PengajuanListing::class, 'listing_id', 'listing_id'); }

    /** Scope: relasi yang dibutuhkan kartu katalog (mencegah N+1). */
    public function scopeKatalog($q) { return $q->with(['seller', 'category', 'safezone', 'images']); }

    // ---- accessor agar Blade memakai nama kolom yang sama seperti sebelumnya ----
    public function getHargaTampilAttribute(): float { return (float) ($this->tipe_layanan === 'SEWA' ? $this->harga_sewa_per_hari : $this->harga); }
    public function getNamaKategoriAttribute(): ?string { return $this->category?->nama_kategori; }
    public function getSlugKategoriAttribute(): ?string { return $this->category?->slug; }
    public function getNamaPenjualAttribute(): ?string { return $this->seller?->nama; }
    public function getKotaPenjualAttribute(): ?string { return $this->seller?->kota; }
    public function getRatingPenjualAttribute(): float { return (float) ($this->seller?->rating_rata ?? 0); }
    public function getUlasanPenjualAttribute(): int { return (int) ($this->seller?->jumlah_ulasan ?? 0); }
    public function getNamaSafezoneAttribute(): ?string { return $this->safezone?->nama_lokasi; }
    public function getJenisSafezoneAttribute(): ?string { return $this->safezone?->jenis; }
    public function getGambarUtamaAttribute(): ?string { return $this->images->first()?->url_gambar; }
}
