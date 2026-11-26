<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $table = 'conversations';
    protected $primaryKey = 'conversation_id';
    public $timestamps = false;

    protected $fillable = [
        'listing_id',
        'buyer_id',
        'seller_id',
        'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
        ];
    }

    public function messages() { return $this->hasMany(Message::class, 'conversation_id', 'conversation_id'); }
    public function listing() { return $this->belongsTo(Listing::class, 'listing_id', 'listing_id'); }
    public function buyer() { return $this->belongsTo(User::class, 'buyer_id', 'user_id'); }
    public function seller() { return $this->belongsTo(User::class, 'seller_id', 'user_id'); }
    public function pesanTerakhir() { return $this->hasOne(Message::class, 'conversation_id', 'conversation_id')->latestOfMany('message_id'); }

    public function getJudulListingAttribute(): ?string { return $this->listing?->judul; }
    public function getTipeLayananAttribute(): ?string { return $this->listing?->tipe_layanan; }
    public function getNamaPembeliAttribute(): ?string { return $this->buyer?->nama; }
    public function getNamaPenjualAttribute(): ?string { return $this->seller?->nama; }
    public function getPesanTerakhirTeksAttribute(): ?string { return $this->pesanTerakhir?->isi_pesan; }
}
