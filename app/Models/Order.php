<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Order extends Model
{
    protected $fillable = [
          'customer_id',
    'user_id',
    'order_number',
    'subtotal',
    'vat_percent',
    'vat_amount',
    'total',
    'grand_total',
    'payment_status','shipping',
    'payment_method',
    'stripe_payment_id',	'coupon_code','discount_amount','offer_id','offer_discount',
    'priority_service','priority_fee','priority_dispatch_date','priority_cutoff_met',
    'decora_status','decora_xml_file','decora_order_no','decora_sent_at','decora_acknowledged_at','decora_error',

    ];

    protected $casts = [
        'priority_service' => 'boolean',
        'priority_fee' => 'decimal:2',
        'priority_dispatch_date' => 'date',
        'priority_cutoff_met' => 'boolean',
        'decora_sent_at' => 'datetime',
        'decora_acknowledged_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function decoraAcknowledgements()
    {
        return $this->hasMany(DecoraOrderAcknowledgement::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
	public function customerAddress()
	{
		return $this->belongsTo(
			CustomerAddress::class,
			'customer_id', // Foreign key on orders table
			'id'           // Primary key on customer_addresses table
		);
	}
	public function getAppliedOffersAttribute()
{
    if (!$this->offer_id) {
        return collect();
    }

    $ids = json_decode($this->offer_id, true);

    return Offer::whereIn('id', $ids)->get();
}

}
