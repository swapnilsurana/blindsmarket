<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrioritySetting extends Model
{
    protected $fillable = [
        'enabled',
        'fee',
        'cutoff_time',
        'countdown_enabled',
        'postcode_exclusions',
        'dispatch_message',
        'supplier_priority_enabled',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'fee' => 'decimal:2',
        'countdown_enabled' => 'boolean',
        'supplier_priority_enabled' => 'boolean',
    ];

    public static function current(): self
    {
        return self::firstOrCreate(
            ['id' => 1],
            [
                'enabled' => true,
                'fee' => 19.95,
                'cutoff_time' => '11:00:00',
                'countdown_enabled' => true,
                'postcode_exclusions' => "BT",
                'dispatch_message' => 'Manufactured same day and dispatched faster.',
                'supplier_priority_enabled' => true,
            ]
        );
    }
}
