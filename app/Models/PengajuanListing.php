<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanListing extends Model
{
    protected $table = 'pengajuan_listing';
    protected $primaryKey = 'pengajuan_id';
    public $timestamps = false;

    protected $fillable = [
        'listing_id',
        'diajukan_oleh',
        'ditinjau_oleh',
        'status',
        'catatan_admin',
        'ditinjau_at',
    ];

    protected function casts(): array
    {
        return [
            'ditinjau_at' => 'datetime',
        ];
    }

    public function listing() { return $this->belongsTo(Listing::class, 'listing_id', 'listing_id'); }
    public function pengaju() { return $this->belongsTo(User::class, 'diajukan_oleh', 'user_id'); }
    public function peninjau() { return $this->belongsTo(User::class, 'ditinjau_oleh', 'user_id'); }
}
