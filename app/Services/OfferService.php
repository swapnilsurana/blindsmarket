<?php 
namespace App\Services;

use App\Models\Offer;
use App\Models\Order;

class OfferService
{
    public function calculate($cartItems, $user = null)
    {
        $cartTotal = 0;

        foreach ($cartItems as $item) {
            $price = $item->custom_price ?? ($item->product->price ?? 0);
            $cartTotal += $price * $item->quantity;
        }

        // ✅ First order logic
        if ($user) {
            $isFirstOrder = !Order::where('user_id', $user->id)->exists();
        } else {
            $isFirstOrder = true;
        }

        $query = Offer::where('auto_apply', 1)
            ->where('is_active', 1)
            ->where('applicability', 'cart')
            ->where(function ($q) use ($cartTotal) {
                $q->whereNull('min_order_value')
                  ->orWhere('min_order_value', '<=', $cartTotal);
            });

        if ($isFirstOrder) {
            $query->where('type', 'joining');
        } else {
            $query->where('type', '!=', 'joining');
        }

        $offers = $query->get();

        $bestDiscount = 0;
        $bestOffer = null;

        foreach ($offers as $offer) {

            $discount = $offer->type == 'percentage'
                ? ($cartTotal * $offer->value) / 100
                : $offer->value;

            if ($discount > $bestDiscount) {
                $bestDiscount = $discount;
                $bestOffer = $offer;
            }
        }

        return [
            'offer' => $bestOffer,
            'discount' => $bestDiscount,
            'cart_total' => $cartTotal
        ];
    }
}