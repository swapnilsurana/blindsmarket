<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model {
    protected $fillable = ['user_id','name','message','designation','approved','rating'];
    public function user() { return $this->belongsTo(User::class); }
}
