<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RoomType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'image',
        'description',
        'is_active',
        'sort_order'
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    // Generate slug automatically
    public static function boot()
    {
        parent::boot();

        static::creating(function ($roomType) {
            if (empty($roomType->slug)) {
                $roomType->slug = \Str::slug($roomType->name);
            }
        });

        static::updating(function ($roomType) {
            if ($roomType->isDirty('name') && empty($roomType->slug)) {
                $roomType->slug = \Str::slug($roomType->name);
            }
        });
    }
}