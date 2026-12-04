<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model {
    protected $table = 'product_variants';
    protected $fillable = [
    'product_id', 'sku', 'price', 'stock', 'options',
    'color', 'fabric_code', 'type', 'price_group',
    'fabric_width', 'vertical_repeat', 'horizontal_repeat',
    'stitch_style', 'primary_image', 'secondary_image', 'is_active','description','material_id','is_fabric'
];
    public function product() { return $this->belongsTo(Product::class); }
	
}
