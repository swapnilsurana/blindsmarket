<?php 
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceTable extends Model
{
    protected $fillable = [
        'category_id','price_group','width','drop','price',
        'unit','fabric_type','control_type','is_active','system_type','code'
    ];
}
