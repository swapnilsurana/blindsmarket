<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class NewOfferCreatedMail extends Mailable implements ShouldQueue
{
    use SerializesModels;

    public $offer;

    public function __construct($offer)
    {
        $this->offer = $offer;
    }

    public function build()
    {
        return $this->subject('🎉 New Offer Just Launched!')
            ->view('emails.new-offer-created');
    }
}
