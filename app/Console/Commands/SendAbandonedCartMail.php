<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Models\CartSession;
use App\Models\Cart;
use App\Models\User;
use App\Models\EmailTemplate;

class SendAbandonedCartMail extends Command
{
    protected $signature = 'cart:mail';

    protected $description = 'Send abandoned cart emails using DB template';

    public function handle()
    {
        $this->info('Abandoned cart cron started...');

        // Get template from DB
        $template = EmailTemplate::where('key', 'cart_abandonment')
            ->where('is_active', 1)
            ->first();


        if (!$template) {
            Log::warning('Cart abandonment email template missing or inactive.');
            $this->error('Cart abandonment template not found.');
            return;
        }
        // Get abandoned sessions using model scope
        $abandonedSessions = CartSession::abandoned()->get();

        if ($abandonedSessions->isEmpty()) {
            $this->info('No abandoned carts found.');
            return;
        }
		$customer_name ='';
        foreach ($abandonedSessions as $cartSession) {

            // Fetch cart items
            $cartItems = Cart::where(function ($query) use ($cartSession) {
                if ($cartSession->user_id) {
                    $query->where('user_id', $cartSession->user_id);
					//$customer_name = 'there';
					$user = User::where('id', $cartSession->user_id)->first();
					$customer_name = $user ? $user->name : '';
                } else {
					$customer_name = 'there';
                    $query->where('session_id', $cartSession->session_id);
                }
            })->get();

            if ($cartItems->isEmpty()) {
                continue;
            }

            // Generate recovery link
           if ($cartSession->session_id) {
				$cartLink = route('cart.recover', $cartSession->session_id);
			} else {
				$cartLink = route('cart.recover', $cartSession->user_id);
			}

            // Replace placeholders
            $body = str_replace(
                [
                    '{{customer_name}}',
                    '{{cart_link}}',
                    '{{company_name}}',
                    '{{company_address}}',
                ],
                [
					$customer_name,
                    $cartLink,
                    config('app.name'),
                    config('app.address') ?? 'London, UK',
                ],
                $template->body
            );

            try {

                Mail::html($body, function ($message) use ($cartSession, $template) {
                    $message->to($cartSession->email)
                            ->subject($template->subject);
                });

                $cartSession->markMailSent();

                $this->info('Mail sent to: ' . $cartSession->email);

            } catch (\Exception $e) {
                Log::error('Failed to send abandoned cart email.', [
                    'email' => $cartSession->email,
                    'error' => $e->getMessage(),
                ]);

                $this->error('Failed for: ' . $cartSession->email);
                $this->error($e->getMessage());
            }
        }

        $this->info('Abandoned cart cron finished.');
    }
}