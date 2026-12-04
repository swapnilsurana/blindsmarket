<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WelcomeNewUserMail extends Mailable
{
    use SerializesModels;

    public $user;
    public $plainPassword;
    public $offerName;
    public $offerCode;

    public function __construct($user, $plainPassword, $offerName, $offerCode)
    {
        $this->user = $user;
        $this->plainPassword = $plainPassword;
        $this->offerName = $offerName;
        $this->offerCode = $offerCode;
    }

    public function build()
    {
        return $this->subject('Welcome! Your Account & Exclusive Offer Inside 🎉')
                    ->view('emails.welcome_new_user');
    }
}
