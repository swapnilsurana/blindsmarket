<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Color extends Model
{
	use HasFactory;

    protected $fillable = [
        'name',          // 👈 Add this
        'hex_code','is_active'      // Add any other columns you save (optional)
       
    ];
	 protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }
    //
	public function product()
	{
		return $this->belongsTo(Product::class);
	}
	public function products()
{
    return $this->hasMany(Product::class, 'color_id');
}
}
