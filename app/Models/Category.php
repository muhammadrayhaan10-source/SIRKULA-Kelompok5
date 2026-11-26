<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $table = 'categories';
    protected $primaryKey = 'category_id';
    public $timestamps = false;

    protected $fillable = [
        'nama_kategori',
        'slug',
        'parent_id',
    ];

    public function listings() { return $this->hasMany(Listing::class, 'category_id', 'category_id'); }
    public function parent() { return $this->belongsTo(self::class, 'parent_id', 'category_id'); }
}
