<?php 
namespace App\Services;

use App\Models\Coupon;

class CouponService
{
    public static function validate($code, $user, $cartItems, $cartTotal)
{
    $coupon = \App\Models\Coupon::where('code', $code)
        ->where('is_active', true)
        ->first();

    if (!$coupon) {
        return ['status' => false, 'message' => 'Invalid coupon code'];
    }

    if ($coupon->starts_at && now()->lt($coupon->starts_at)) {
        return ['status' => false, 'message' => 'Coupon not started yet'];
    }

    if ($coupon->ends_at && now()->gt($coupon->ends_at)) {
        return ['status' => false, 'message' => 'Coupon expired'];
    }

    if ($coupon->usage_limit && $coupon->used_count >= $coupon->usage_limit) {
        return ['status' => false, 'message' => 'Coupon usage limit reached'];
    }

    if (
    $coupon->minimum_order_amount !== null &&
    (float) $cartTotal < (float) $coupon->minimum_order_amount
) {
    return [
        'status' => false,
        'message' => 'Minimum order amount is £' . $coupon->minimum_order_amount
    ];
}

    // First time user check
    if ($coupon->first_time_user_only && $user && $user->orders()->count() > 0) {
        return ['status' => false, 'message' => 'Coupon only for new users'];
    }

    // Product restriction check
    if ($coupon->applicable_products) {
        $valid = collect($coupon->applicable_products);

        $hasValidProduct = $cartItems->contains(function ($item) use ($valid) {
            return $valid->contains($item->product_id);
        });

        if (!$hasValidProduct) {
            return ['status' => false, 'message' => 'Coupon not valid for selected products'];
        }
    }
	if ($coupon->usage_per_user && $user) {

		$userUsageCount = \DB::table('coupon_usages')
			->where('coupon_id', $coupon->id)
			->where('user_id', $user->id)
			->count();

		if ($userUsageCount >= $coupon->usage_per_user) {
			return [
				'status' => false,
				'message' => 'You have already used this coupon'
			];
		}
	}


    return ['status' => true, 'coupon' => $coupon];
}

}
