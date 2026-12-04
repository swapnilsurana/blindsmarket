<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use App\Models\Cart;

class SyncCartAfterLogin
{
    public function handle(Login $event)
    {
        $sessionCart = session()->get('cart', []);
        foreach ($sessionCart as $productId => $item) {
            $cart = Cart::firstOrNew([
                'user_id' => $event->user->id,
                'product_id' => $productId,
            ]);
            $cart->quantity += $item['quantity'];
            $cart->save();
        }
        session()->forget('cart');
    }
}
