<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Banner extends Model
{
    //
	 use HasFactory;

    protected $fillable = [
        'title',
        'image',
        'active',
        'url',
        'is_static',
    ];
	 protected $casts = [
        'active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('active', 1);
    }
}
