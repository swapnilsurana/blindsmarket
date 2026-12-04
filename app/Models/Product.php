<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;


class Product extends Model {
    protected $fillable = [
        'brand_id','category_id','name','slug',
        'short_description','description','price','stock','sku','is_active','blind_type_code',
		'range',
		'color_id',
		'material_id',
		'fabric_width',
		'vertical_repeat',
		'horizontal_repeat',
		'stitch_style','fabric_code', 'primary_image','secondary_image', 'is_fabric','type','price_group','slat_size',
            'headrail_bottom_bar',
            'cord_ladder',
            'head_rail_size',
            'bottom_rail_size',
            'minimum_width',
            'maximum_width',
            'minimum_drop',
            'maximum_drop',
            'raise_control',
            'tilt_control',
            'tilt_option',
            'child_safety',
            'easy_wipe',
            'fire_resistant',
            'tilt_and_lift','specification_file','recommended_tapes','secondary_image_2','ladder_size','available_as', 'valance_shape','cord_condensed_colour','no_of_colours','light_filtration','applications','fabric_weight','fabric_thickness','vertical_width','roll_width','roller_roll_length','vertical_roll_length','roll_direction','fabric_properties','minimum_no_of_join_by_drop','minimum_no_of_join_by_width','maximum_no_of_join_by_width','maximum_no_of_join_by_drop','roller_tube','available_as',
                'roller_tube_size',
                'allergy_friendy',
                'uv_resistant',
                'low_voc',
                'recyclable',
                'best_for', 'fabric_width_in_mt',
                'sustainibility',
                'light_characterstics',
                'moist_envoirnment',
                'cleaning_maintence',
                'fabric_handle','use_custom_markup','markup_type','markup_value',
                'priority_override','priority_enabled','priority_max_qty'
    ];

    public function brand() { return $this->belongsTo(Brand::class); }
    public function category() { return $this->belongsTo(Category::class); }
    public function images() { return $this->hasMany(ProductImage::class); }
    public function primaryImage() { return $this->hasOne(ProductImage::class)->where('is_primary', true); }
    public function variants() { return $this->hasMany(ProductVariant::class); }
    public function attributes() { 
        return $this->belongsToMany(AttributeValue::class, 'product_attribute_value', 'product_id', 'attribute_value_id');
    }
    public function reviews() { return $this->hasMany(Review::class); }
    
    // Helper methods for ratings
    public function averageRating() {
        return $this->reviews()->avg('rating') ?? 0;
    }
    
    public function totalReviews() {
        return $this->reviews()->count();
    }
	  public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

public function color()
{
    return $this->belongsTo(Color::class, 'color_id');
}
public function material()
{
    return $this->belongsTo(Material::class, 'material_id');
}

public function priceTable()
{
    return $this->hasMany(PriceTable::class, 'category_id', 'category_id');
}
public function tags()
{
    return $this->belongsToMany(Tag::class);
}
}
