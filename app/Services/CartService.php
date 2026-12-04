<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Offer;

class CartService
{
    public function getCartItems()
    {
        return Cart::where(function ($query) {

            if (auth()->check()) {
                $query->where('user_id', auth()->id());
            } else {
                $query->where('session_id', session()->getId());
            }

        })->get();
    }

    public function calculateTotals($cartItems, $offerDiscount = 0, $couponDiscount = 0, $priorityFee = 0)
	{
		$cartTotal = $cartItems->sum(function ($item) {
			$price = $item->custom_price ?? ($item->product->price ?? 0);
			return $price * $item->quantity;
		});

		$subtotalAfterOffer = max($cartTotal - $offerDiscount, 0);
		$subtotalAfterDiscount = max($subtotalAfterOffer - $couponDiscount, 0);

		$vatPercent = 20;

		$priorityFee = round((float) $priorityFee, 2);

		// Priority Service replaces standard delivery instead of adding on top of it.
		$shippingCharge = $priorityFee > 0 ? 0 : (($subtotalAfterDiscount <= 800) ? 14 : 0);

		$vatAmount = round((($subtotalAfterDiscount + $shippingCharge + $priorityFee) * $vatPercent) / 100, 2);

		$finalTotal = round($subtotalAfterDiscount + $shippingCharge + $priorityFee + $vatAmount, 2);

		return [
			'cartTotal' => $cartTotal,
			'subtotalAfterOffer' => $subtotalAfterOffer,
			'subtotalAfterDiscount' => $subtotalAfterDiscount,
			'shippingCharge' => $shippingCharge,
			'priorityFee' => $priorityFee,
			'vatPercent' => $vatPercent,
			'vatAmount' => $vatAmount,
			'finalTotal' => $finalTotal
		];
	}

    private function getActiveOffer($cartTotal)
    {
        // Manual offer first
        if (session('active_offer_id')) {
            return Offer::find(session('active_offer_id'));
        }

        // Auto apply Joining Offer
        $offer = Offer::where('auto_apply', 1)
            ->where('is_active', 1)
            ->where(function ($q) use ($cartTotal) {
                $q->whereNull('min_order_value')
                  ->orWhere('min_order_value', '<=', $cartTotal);
            })
            ->where(function ($q) {
                $q->whereNull('starts_at')
                  ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('ends_at')
                  ->orWhere('ends_at', '>=', now());
            })
            ->orderBy('priority', 'asc')
            ->first();

        if ($offer) {
            session(['active_offer_id' => $offer->id]);
        }

        return $offer;
    }

    private function applyOffer($cartTotal, $offer)
    {
        if (!$offer) return 0;

        if ($offer->type === 'percentage') {
            return ($cartTotal * $offer->value) / 100;
        }

        return $offer->value;
    }
}
