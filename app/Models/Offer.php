<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Offer extends Model {
    protected $fillable = ['title','description','type','value','applicable_products','applicable_categories','min_order_value','starts_at','ends_at','is_active','slug','image','email_notification','auto_apply','usage_limit','usage_limit_per_user','applicability'];
	protected $casts = [
    'applicable_products' => 'array',
    'applicable_categories' => 'array',
];
    public function product() { return $this->belongsTo(Product::class); }
    public function brand() { return $this->belongsTo(Brand::class); }
}
