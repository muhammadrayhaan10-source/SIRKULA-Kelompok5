<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Handover extends Model
{
    protected $table = 'handovers';
    protected $primaryKey = 'handover_id';
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'safezone_id',
        'jenis',
        'jadwal',
        'dikonfirmasi_at',
        'hasil_cek',
        'catatan_cek',
        'foto_bukti',
        'dicek_oleh',
        'dikonfirmasi_pembeli',
        'dikonfirmasi_penjual',
    ];

    protected function casts(): array
    {
        return [
            'jadwal' => 'datetime',
            'dikonfirmasi_at' => 'datetime',
            'dikonfirmasi_pembeli' => 'boolean',
            'dikonfirmasi_penjual' => 'boolean',
        ];
    }

    public function order() { return $this->belongsTo(Order::class, 'order_id', 'order_id'); }
    public function safezone() { return $this->belongsTo(Safezone::class, 'safezone_id', 'safezone_id'); }
}
