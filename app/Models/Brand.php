<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Brand extends Model {
    protected $fillable = ['name','slug','description','logo','is_active'];

    public function products() {
        return $this->hasMany(Product::class);
    }
	 protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }
}
