<?php

namespace App\Console\Commands;

use App\Mail\DynamicEmail;
use App\Models\Cart;
use App\Models\CartSession;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Services\EmailTemplateService;
use App\Services\OrderEmailContextService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendAbandonedCartMail extends Command
{
    protected $signature = 'cart:mail';

    protected $description = 'Send abandoned cart emails using DB template';

    public function handle()
    {
        $this->info('Abandoned cart cron started...');

        $template = EmailTemplate::where('key', 'cart_abandonment')
            ->where('is_active', 1)
            ->first();

        if (!$template) {
            Log::warning('Cart abandonment email template missing or inactive.');
            $this->error('Cart abandonment template not found.');
            return;
        }

        $abandonedSessions = CartSession::abandoned()->get();

        if ($abandonedSessions->isEmpty()) {
            $this->info('No abandoned carts found.');
            return;
        }

        foreach ($abandonedSessions as $cartSession) {
            $customerName = 'there';
            $cartItems = Cart::with('product')
                ->where(function ($query) use ($cartSession, &$customerName) {
                    if ($cartSession->user_id) {
                        $query->where('user_id', $cartSession->user_id);
                        $user = User::find($cartSession->user_id);
                        $customerName = $user ? $user->name : 'there';
                    } else {
                        $query->where('session_id', $cartSession->session_id);
                    }
                })
                ->get();

            if ($cartItems->isEmpty()) {
                continue;
            }

            $cartLink = $cartSession->session_id
                ? route('cart.recover', $cartSession->session_id)
                : route('cart.recover', $cartSession->user_id);

            $rendered = EmailTemplateService::render('cart_abandonment', [
                'customer_name' => $customerName,
                'cart_link' => $cartLink,
                'cart_items_html' => OrderEmailContextService::forCartItems($cartItems),
            ]);

            if (!$rendered) {
                continue;
            }

            try {
                Mail::to($cartSession->email)->send(
                    new DynamicEmail($rendered['subject'], $rendered['body'])
                );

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
