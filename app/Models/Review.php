<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $table = 'reviews';
    protected $primaryKey = 'review_id';
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'reviewer_id',
        'reviewee_id',
        'rating',
        'komentar',
    ];

    public function reviewer() { return $this->belongsTo(User::class, 'reviewer_id', 'user_id'); }
    public function order() { return $this->belongsTo(Order::class, 'order_id', 'order_id'); }

    public function getNamaReviewerAttribute(): ?string { return $this->reviewer?->nama; }
    public function getKodeOrderAttribute(): ?string { return $this->order?->kode_order; }
    public function getJudulBarangAttribute(): ?string { return $this->order?->items->first()?->listing?->judul; }
    public function getTipeLayananAttribute(): ?string { return $this->order?->items->first()?->tipe_layanan; }
}
