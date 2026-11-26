<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EwalletAccount extends Model
{
    protected $table = 'ewallet_accounts';
    protected $primaryKey = 'ewallet_id';
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'provider',
        'nomor_ewallet',
        'atas_nama',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }
}
