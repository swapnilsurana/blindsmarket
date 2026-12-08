<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores parsed Decora EDI order acknowledgement XML records downloaded from SFTP.
 */
class DecoraOrderAcknowledgement extends Model
{
    protected $fillable = [
        'order_id',
        'remote_file_name',
        'local_path',
        'decora_order_no',
        'customer_order_no',
        'customer_reference',
        'order_date',
        'required_date',
        'nett_total',
        'vat_total',
        'gross_total',
        'header_attributes',
        'details',
        'downloaded_at',
    ];

    protected $casts = [
        'order_date' => 'date',
        'required_date' => 'date',
        'nett_total' => 'decimal:2',
        'vat_total' => 'decimal:2',
        'gross_total' => 'decimal:2',
        'header_attributes' => 'array',
        'details' => 'array',
        'downloaded_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
