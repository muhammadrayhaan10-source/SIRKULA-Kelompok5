<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Withdrawal extends Model
{
    protected $table = 'withdrawals';
    protected $primaryKey = 'withdraw_id';
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'ewallet_id',
        'jumlah',
        'biaya_admin',
        'status',
        'diproses_at',
        'diproses_oleh',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'float',
            'biaya_admin' => 'float',
            'diproses_at' => 'datetime',
        ];
    }

    public function user() { return $this->belongsTo(User::class, 'user_id', 'user_id'); }
    public function ewallet() { return $this->belongsTo(EwalletAccount::class, 'ewallet_id', 'ewallet_id'); }

    public function getNamaUserAttribute(): ?string { return $this->user?->nama; }
    public function getProviderAttribute(): ?string { return $this->ewallet?->provider; }
    public function getNomorEwalletAttribute(): ?string { return $this->ewallet?->nomor_ewallet; }
    public function getAtasNamaAttribute(): ?string { return $this->ewallet?->atas_nama; }
    public function getTotalDipotongAttribute(): float { return (float) $this->jumlah + (float) $this->biaya_admin; }
}
