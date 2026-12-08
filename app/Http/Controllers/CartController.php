<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cart;
use Illuminate\Support\Facades\Auth;
use App\Services\CouponService;
use App\Models\CartSession;
use App\Services\CartService;
use App\Services\OfferService;
use App\Models\Offer;
use App\Services\PriorityService;

class CartController extends Controller
{
    protected $cartService;
    protected $priorityService;

    public function __construct(CartService $cartService, PriorityService $priorityService)
    {
        $this->cartService = $cartService;
        $this->priorityService = $priorityService;
    }

    /*
    |--------------------------------------------------------------------------
    | CART PAGE
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $cartItems = $this->getCartItems();

     //$offerData = app(\App\Services\OfferService::class)->calculate($cartItems, auth()->user());
	 $offerData =  $this->resolveOffers( $cartItems);
	   $offers = $offerData['offer'] ? collect([$offerData['offer']]) : collect();

		$offerDiscount = $offerData['discount'];
		$productDiscount =0;

		$couponDiscount = session('coupon.discount', 0);

        $priorityValidation = $this->priorityService->validate($cartItems);
        $prioritySelected = session('priority_service', false) && $priorityValidation['eligible'];

		$totals = $this->cartService->calculateTotals(
			$cartItems,
			$offerDiscount + $productDiscount,
			$couponDiscount,
            $prioritySelected ? $priorityValidation['priorityFee'] : 0
		);
		session()->put('applied_offer', [
			'id' => optional($offerData['offer'])->id,
			'title' => optional($offerData['offer'])->title,
			'discount' => $offerDiscount
		]);

        return view('pages.cart', [
            'cartItems' => $cartItems,
            'offers' => $offers,
            'offerDiscount' => $offerDiscount,
            'couponDiscount' => $couponDiscount,
            'discount' => $offerDiscount + $couponDiscount,
            'shippingCharge' => $totals['shippingCharge'],
            'vatPercent' => $totals['vatPercent'],
            'vatAmount' => $totals['vatAmount'],
            'grandTotal' => $totals['finalTotal'],
            'finalTotal' => $totals['subtotalAfterDiscount'],
            'cartTotal' => $totals['cartTotal'],
            'priorityValidation' => $priorityValidation,
            'prioritySelected' => $prioritySelected,
            'priorityFee' => $totals['priorityFee']
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ADD ITEM TO CART
    |--------------------------------------------------------------------------
    */

    public function add(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer',
            'custom_price' => 'nullable|numeric',
            'custom_attributes' => 'nullable|array',
        ]);

        $userId = Auth::check() ? Auth::id() : null;
        $sessionId = $userId ? null : session()->getId();

        $cart = Cart::create([
            'user_id' => $userId,
            'session_id' => $sessionId,
            'product_id' => $validated['product_id'],
            'quantity' => 1,
            'custom_price' => $validated['custom_price'],
            'custom_attributes' => $validated['custom_attributes'],
        ]);

        $this->updateCartSession();

        return response()->json([
            'success' => true,
            'message' => 'Item added to cart',
            'cart_id' => $cart->id,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE CART
    |--------------------------------------------------------------------------
    */

    public function updateCart(Request $request, $id)
    {
        try {

            $cartItem = Cart::with('product')->findOrFail($id);

            $cartItem->quantity = (int)$request->quantity;
            $cartItem->save();

            $unitPrice = $cartItem->custom_price !== null
                ? (float) $cartItem->custom_price
                : CartService::addVat((float) ($cartItem->product->price ?? 0));
            $itemTotal = $unitPrice * $cartItem->quantity;

            $cartItems = $this->getCartItems();

            $offerData = $this->resolveOffers($cartItems);

            $offerDiscount = $offerData['discount'];
			$couponData = session('coupon');

			$couponDiscount = 0;

			if ($couponData && isset($couponData['code'])) {

				$cartTotal = $cartItems->sum(function ($item) {
					$price = $item->custom_price !== null
                        ? (float) $item->custom_price
                        : CartService::addVat((float) ($item->product->price ?? 0));
					return $price * $item->quantity;
				});

				$result = \App\Services\CouponService::validate(
					$couponData['code'],
					auth()->user(),
					$cartItems,
					$cartTotal
				);

				if ($result['status']) {

					$coupon = $result['coupon'];

					foreach ($cartItems as $item) {

						$price = $item->custom_price !== null
                            ? (float) $item->custom_price
                            : CartService::addVat((float) ($item->product->price ?? 0));
						$itemTotal = $price * $item->quantity;

						// âœ… Product specific coupon
						if ($coupon->product_id && $coupon->product_id != $item->product_id) {
							continue;
						}

						if ($coupon->type === 'percentage') {
							$couponDiscount += ($itemTotal * $coupon->value) / 100;
						} else {
							$couponDiscount += $coupon->value;
						}
					}

					// max cap
					if ($coupon->maximum_discount_amount) {
						$couponDiscount = min($couponDiscount, $coupon->maximum_discount_amount);
					}

					// ðŸ”¥ update session
					session()->put('coupon.discount', round($couponDiscount, 2));

				} else {
					// âŒ coupon no longer valid â†’ remove it
					session()->forget('coupon');
					$couponDiscount = 0;
				}
			}
            $priorityValidation = $this->priorityService->validate($cartItems);
            $prioritySelected = session('priority_service', false) && $priorityValidation['eligible'];

            $totals = $this->cartService->calculateTotals(
                $cartItems,
                $offerDiscount,
                $couponDiscount,
                $prioritySelected ? $priorityValidation['priorityFee'] : 0
            );
			session()->put('applied_offer', [
				'id' => optional($offerData['offer'])->id,
				'title' => optional($offerData['offer'])->title,
				'discount' => $offerDiscount
			]);
			//echo "<pre>";print_r($offerData['offer']->title); exit;
		/* 	if($offerData){
				$offer_name = $offerData['offer']->title;
			}else{
				$offer_name = '';
			} */

            return response()->json([
                'success' => true,
                'item_total' => round($itemTotal, 2),
				'offer_title' => isset($offerData['offer']) ? $offerData['offer']->title : null,
                'cart_total' => $totals['cartTotal'],
                'offer_discount' => $offerDiscount,
                'coupon_discount' => $couponDiscount,
                'shipping_charge' => $totals['shippingCharge'],
                'priority_fee' => $totals['priorityFee'],
                'priority_selected' => $prioritySelected,
                'priority_validation' => $priorityValidation,
                'vatPercent' => $totals['vatPercent'],
                'vatAmount' => $totals['vatAmount'],
                'grandTotal' => $totals['finalTotal'],
                'finalTotal' => $totals['subtotalAfterDiscount'],

            ]);

        } catch (\Throwable $e) {

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | REMOVE ITEM FROM CART
    |--------------------------------------------------------------------------
    */

    public function removeFromCart($id)
    {
        $item = Cart::findOrFail($id);
        $item->delete();

        return response()->json([
            'success' => true
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | APPLY COUPON
    |--------------------------------------------------------------------------
    */

    public function applyCoupon(Request $request)
    {
        $request->validate([
            'code' => 'required|string'
        ]);

        $cartItems = $this->getCartItems();

        if ($cartItems->isEmpty()) {
            return back()->with('error', 'Your cart is empty');
        }

        $cartTotal = $cartItems->sum(function ($item) {
            $price = $item->custom_price !== null
                ? (float) $item->custom_price
                : CartService::addVat((float) ($item->product->price ?? 0));
            return $price * $item->quantity;
        });

        $result = CouponService::validate(
            $request->code,
            auth()->user(),
            $cartItems,
            $cartTotal
        );

        if (!$result['status']) {
            return back()->with('error', $result['message']);
        }

        $coupon = $result['coupon'];

		$discount = 0;

		foreach ($cartItems as $item) {

			$price = $item->custom_price !== null
                ? (float) $item->custom_price
                : CartService::addVat((float) ($item->product->price ?? 0));
			$itemTotal = $price * $item->quantity;

			// âœ… If coupon is product-specific
			if ($coupon->product_id && $coupon->product_id != $item->product_id) {
				continue;
			}

			if ($coupon->type === 'percentage') {
				$discount += ($itemTotal * $coupon->value) / 100;
			} else {
				$discount += $coupon->value;
			}
		}

		// âœ… Apply max discount cap
		if ($coupon->maximum_discount_amount) {
			$discount = min($discount, $coupon->maximum_discount_amount);
		}
		

        session()->put('coupon', [
            'code' => $coupon->code,
            'discount' => round($discount,2)
        ]);

        return back()->with('success', 'Coupon applied successfully');
    }

    /*
    |--------------------------------------------------------------------------
    | GET CART ITEMS
    |--------------------------------------------------------------------------
    */

    private function getCartItems()
    {
        if (auth()->check()) {
            return Cart::with('product.brand')
                ->where('user_id', auth()->id())
                ->get();
        }

        return Cart::with('product.brand')
            ->whereNull('user_id')
            ->where('session_id', session()->getId())
            ->get();
    }

    /*
    |--------------------------------------------------------------------------
    | RESOLVE BEST OFFER
    |--------------------------------------------------------------------------
    */

    private function resolveOffers($cartItems)
	{
		$cartTotal = 0;
		$productDiscount = 0;

		foreach ($cartItems as $item) {

			$price = $item->custom_price !== null
                ? (float) $item->custom_price
                : CartService::addVat((float) ($item->product->price ?? 0));

			// ðŸ”¥ PRODUCT LEVEL OFFER
			$productOffer = Offer::where('applicability', 'product')
				->where('product_id', $item->product_id)
				->where('is_active', 1)
				->first();

			if ($productOffer) {
				if ($productOffer->type == 'percentage') {
					$discount = ($price * $productOffer->value) / 100;
				} else {
					$discount = $productOffer->value;
				}

				$price -= $discount;
				$productDiscount += $discount * $item->quantity;
			}

			$cartTotal += $price * $item->quantity;
		}

		 if (auth()->check()) {
			// Logged-in user â†’ check orders
			$isFirstOrder = !\App\Models\Order::where('user_id', auth()->id())->exists();
		} else {
			// Guest â†’ always first order
			$isFirstOrder = true;
		}

		$query = Offer::where('auto_apply', 1)
			->where('is_active', 1)
			->where('applicability', 'cart')
			->where(function ($q) use ($cartTotal) {
				$q->whereNull('min_order_value')
				  ->orWhere('min_order_value', '<=', $cartTotal);
			});

		// ðŸ”¥ MAIN LOGIC
		if ($isFirstOrder) {
			// âœ… ONLY joining offer
			$query->where('slug', 'joining-offer');
		} else {
			// âŒ EXCLUDE joining offer
			$query->where('type', '!=', 'joining');
		}

		$cartOffers = $query->get();

		$bestDiscount = 0;
		$bestOffer = null;

		foreach ($cartOffers as $offer) {
			// ðŸ” Joining Offer Check
			if ($offer->type == 'joining') {

				$email = auth()->check()
					? auth()->user()->email
					: session('checkout_email'); // ðŸ‘ˆ important for guest

				if (!$this->isFirstOrder($email, auth()->id())) {
					continue; // âŒ skip this offer
				}
			}

			// âœ… Normal discount logic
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
			'product_discount' => $productDiscount,
			'updated_cart_total' => $cartTotal
		];
	}
	private function isFirstOrder($email, $userId = null)
	{
		return app(OfferService::class)->isFirstOrder($email, $userId);
	}
    /*
    |--------------------------------------------------------------------------
    | APPLY OFFER LOGIC
    |--------------------------------------------------------------------------
    */

    private function applyOffer($cartItems,$cartTotal,$offer)
    {
        if(!$offer) return 0;

        if($offer->type == 'percentage'){
            return ($cartTotal * $offer->value)/100;
        }

        return $offer->value;
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE CART SESSION
    |--------------------------------------------------------------------------
    */

    private function updateCartSession()
    {
        $sessionId = session()->getId();

        CartSession::updateOrCreate(
            [
                'user_id' => auth()->check() ? auth()->id() : null,
                'session_id' => auth()->check() ? null : $sessionId,
            ],
            [
                'last_activity' => now(),
                'email' => auth()->check() ? auth()->user()->email : null,
            ]
        );
    }
}
