<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CartSession extends Model
{
    use HasFactory;

    protected $table = 'cart_sessions';

    protected $fillable = [
        'user_id',
        'session_id',
        'email',
        'last_activity',
        'abandoned_mail_sent',
        'recovered',
    ];

    protected $casts = [
        'last_activity' => 'datetime',
        'abandoned_mail_sent' => 'boolean',
        'recovered' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | Scope: Abandoned
    |--------------------------------------------------------------------------
    */

    public function scopeAbandoned($query)
    {
        return $query->where('last_activity', '<=', now()->subHour())
            ->where('abandoned_mail_sent', 0)
            ->where('recovered', 0)
            ->whereNotNull('email');
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function markMailSent()
    {
        $this->update([
            'abandoned_mail_sent' => 1
        ]);
    }

    public function markRecovered()
    {
        $this->update([
            'recovered' => 1
        ]);
    }
}