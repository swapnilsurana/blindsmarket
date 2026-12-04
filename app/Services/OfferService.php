<?php 
namespace App\Services;

use App\Models\Offer;
use App\Models\Order;
use App\Models\User;

class OfferService
{
    /**
     * Determine whether the customer (by user ID and/or email) has placed no prior orders.
     */
    public function isFirstOrder(?string $email = null, ?int $userId = null): bool
    {
        if ($userId && Order::where('user_id', $userId)->exists()) {
            return false;
        }

        if ($email) {
            $hasPriorOrderForEmail = Order::where(function ($query) use ($email) {
                $query->whereHas('customerAddress', function ($addressQuery) use ($email) {
                    $addressQuery->where('email', $email);
                })->orWhereIn('user_id', User::where('email', $email)->select('id'));
            })->exists();

            if ($hasPriorOrderForEmail) {
                return false;
            }
        }

        return true;
    }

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