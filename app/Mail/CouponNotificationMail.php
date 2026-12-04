<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CouponNotificationMail extends Mailable
{
    use SerializesModels;

    public $coupon;

    public function __construct($coupon)
    {
        $this->coupon = $coupon;
    }

    public function build()
    {
        return $this->subject('New Offer Just For You 🎉')
            ->view('emails.coupon-notification');
    }
}
