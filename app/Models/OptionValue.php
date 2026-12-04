<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class OptionValue extends Model
{
    protected $fillable = ['option_type_id','value','is_default','show_in_options','fabric_code'];

    public function optionType() { return $this->belongsTo(OptionType::class); }
}
