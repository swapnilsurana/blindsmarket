<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = [
        'user_id','name','email','phone','address'
    ];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}