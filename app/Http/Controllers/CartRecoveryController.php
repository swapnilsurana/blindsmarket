<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CartSession;
use App\Models\Cart;

class CartRecoveryController extends Controller
{
    public function recover($session_id)
    {
        $cartSession = CartSession::where('session_id', $session_id)
            ->where('recovered', 0)
            ->first();

        if (!$cartSession) {
            return redirect()->route('cart')
                ->with('error', 'Cart not found or already recovered.');
        }

        // Get cart items
        $cartItems = Cart::where('session_id', $session_id)->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart')
                ->with('error', 'Cart is empty.');
        }

        // Restore session ID
        session()->put('cart_session_id', $session_id);

        // Mark as recovered
        $cartSession->update([
            'recovered' => 1
        ]);

        return redirect()->route('cart.index')
            ->with('success', 'Your cart has been restored!');
    }
}