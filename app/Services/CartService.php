<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Offer;

class CartService
{
    public const VAT_PERCENT = 20;

    public static function addVat(float $exVatAmount, float $vatPercent = self::VAT_PERCENT): float
    {
        return round($exVatAmount * (1 + ($vatPercent / 100)), 2);
    }

    public static function includedVat(float $inclVatAmount, float $vatPercent = self::VAT_PERCENT): float
    {
        if ($inclVatAmount <= 0 || $vatPercent <= 0) {
            return 0.0;
        }

        return round($inclVatAmount - ($inclVatAmount / (1 + ($vatPercent / 100))), 2);
    }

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
			$price = $item->custom_price !== null
				? (float) $item->custom_price
				: self::addVat((float) ($item->product->price ?? 0));
			return $price * $item->quantity;
		});

		$subtotalAfterOffer = max($cartTotal - $offerDiscount, 0);
		$subtotalAfterDiscount = max($subtotalAfterOffer - $couponDiscount, 0);

		$vatPercent = self::VAT_PERCENT;

		$priorityFee = round((float) $priorityFee, 2);

		// Priority Service replaces standard delivery instead of adding on top of it.
		$shippingCharge = $priorityFee > 0 ? 0 : (($subtotalAfterDiscount <= 800) ? 14 : 0);

		$finalTotal = round($subtotalAfterDiscount + $shippingCharge + $priorityFee, 2);

		// Product prices already include VAT; expose the included VAT component for summaries/orders.
		$vatAmount = self::includedVat($finalTotal, $vatPercent);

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
