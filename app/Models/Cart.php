<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    protected $fillable = [
		'user_id', 'product_id', 'quantity', 'custom_price', 'custom_attributes','session_id'
	];

	protected $casts = [
		'custom_attributes' => 'array',
	];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
