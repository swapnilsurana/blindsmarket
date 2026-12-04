<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'is_active',

    ];
	protected $casts = [
        'is_active' => 'boolean',
    ];

    // 🔥 Scope for active tags
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
    /**
     * Products related to this tag
     */
    public function products()
    {
        return $this->belongsToMany(Product::class);
    }
	public function category()
	{
		return $this->belongsTo(Category::class);
	}
}

