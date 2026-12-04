<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model {
    protected $fillable = ['code','type','value','usage_limit','used_count','starts_at','ends_at','is_active','minimum_order_amount',
    'maximum_discount_amount',
    'usage_per_user',
    'first_time_user_only',
    'applicable_products',
    'applicable_categories',
    'allowed_payment_methods','email_notification','applicability'
];
 protected $casts = [
            'starts_at' => 'datetime',
    'ends_at' => 'datetime',
    'is_active' => 'boolean',
    'first_time_user_only' => 'boolean',

    'minimum_order_amount' => 'float',
    'maximum_discount_amount' => 'float',
    'usage_per_user' => 'integer',

    'applicable_products' => 'array',
    'applicable_categories' => 'array',
    'allowed_payment_methods' => 'array',

    ];


    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }
    public function isValid() {
        if (!$this->is_active) return false;
        if ($this->starts_at && now()->lt($this->starts_at)) return false;
        if ($this->ends_at && now()->gt($this->ends_at)) return false;
        if ($this->usage_limit && $this->used_count >= $this->usage_limit) return false;
        return true;
    }
}
