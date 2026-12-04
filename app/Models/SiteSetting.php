<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = [
        'company_name',
        'company_logo',
        'company_address',
        'contact_phone',
        'contact_email',
		'footer_logo','favicon',

        'facebook_url',
        'instagram_url',
        'twitter_url',
        'linkedin_url',
        'stripe_key',
        'stripe_secret',
  'copyright_text',
        'powered_by_text',
        'powered_by_logo',
         

    ];

    public static function firstOrCreateDefault()
    {
        return self::firstOrCreate(['id' => 1]);
    }
}
