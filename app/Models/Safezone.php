<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Safezone extends Model
{
    protected $table = 'safezones';
    protected $primaryKey = 'safezone_id';
    public $timestamps = false;

    protected $fillable = [
        'nama_lokasi',
        'jenis',
        'alamat',
        'kota',
        'latitude',
        'longitude',
        'jam_buka',
        'jam_tutup',
        'is_verified',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
        ];
    }

    public function listings() { return $this->hasMany(Listing::class, 'safezone_id', 'safezone_id'); }
    public function orders() { return $this->hasMany(Order::class, 'safezone_id', 'safezone_id'); }
    public function handovers() { return $this->hasMany(Handover::class, 'safezone_id', 'safezone_id'); }
}
