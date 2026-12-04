<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
	protected $table = 'email_templates'; // optional but recommended

    protected $fillable = [
        'key',
        'name',
        'subject',
        'body',
        'is_active',
    ];
}
