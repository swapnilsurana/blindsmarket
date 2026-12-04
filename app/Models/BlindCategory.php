<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlindCategory extends Model
{
    protected $fillable = [
        'title', 'heading', 'sub_heading', 'image', 'small_description', 'description', 'parent_id', 'status'
    ];

    public function parent()
    {
        return $this->belongsTo(BlindCategory::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(BlindCategory::class, 'parent_id');
    }
}