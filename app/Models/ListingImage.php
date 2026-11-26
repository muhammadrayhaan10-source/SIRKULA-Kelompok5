<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListingImage extends Model
{
    protected $table = 'listing_images';
    protected $primaryKey = 'image_id';
    public $timestamps = false;

    protected $fillable = [
        'listing_id',
        'url_gambar',
        'is_utama',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'is_utama' => 'boolean',
        ];
    }
}
