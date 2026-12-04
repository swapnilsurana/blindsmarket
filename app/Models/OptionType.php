<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class OptionType extends Model
{
    protected $fillable = [
        'category_id','name','type',
        'show_on_product_detail','show_image','can_be_updated'
    ];

    public function category() { return $this->belongsTo(Category::class); }
    public function optionValues() { return $this->hasMany(OptionValue::class); }
	public function values()
{
    return $this->hasMany(\App\Models\OptionValue::class, 'option_type_id');
}


	
}
