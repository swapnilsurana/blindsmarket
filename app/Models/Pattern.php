<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Pattern extends Model
{
    //
	use HasFactory;

    protected $fillable = [
        'name',          // 👈 Add this
        'image',      // Add any other columns you save (optional)
       
    ];
    //
	public function product()
	{
		return $this->belongsTo(Product::class);
	}
}
