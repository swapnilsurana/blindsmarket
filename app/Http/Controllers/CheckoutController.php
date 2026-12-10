<?php
namespace App\Http\Controllers;

use App\Jobs\SendOrderXmlToDecora;
use App\Services\OfferService;
use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\PaymentIntent;
use App\Models\Product;
use App\Models\Cart;
use App\Models\User;
use App\Models\Order;
use App\Models\Offer;
use App\Models\OrderItem;
use App\Models\CartSession;
use App\Models\CustomerAddress;
use Illuminate\Support\Str;
use App\Services\EmailTemplateService;
use App\Services\OrderEmailContextService;
use App\Mail\DynamicEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use App\Mail\WelcomeNewUserMail;
use App\Services\CartService;
use App\Services\DecoraEdiXmlBuilder;
use App\Services\PriorityService;
use Illuminate\Support\Facades\Auth;
use Throwable;

class CheckoutController extends Controller
{
	protected $cartService;
    protected $priorityService;
    protected OfferService $offerService;
    protected DecoraEdiXmlBuilder $ediXmlBuilder;

	public function __construct(
        CartService $cartService,
        PriorityService $priorityService,
        ?OfferService $offerService = null,
        ?DecoraEdiXmlBuilder $ediXmlBuilder = null
    ) {
		$this->cartService = $cartService;
        $this->priorityService = $priorityService;
        $this->offerService = $offerService ?? app(OfferService::class);
        $this->ediXmlBuilder = $ediXmlBuilder ?? app(DecoraEdiXmlBuilder::class);
	}
	public function index()
	{
		$cartItems = $this->getCartItems();

		if ($cartItems->isEmpty()) {
			return redirect('/cart')->with('error','Your cart is empty');
		}

		$offerData = $this->resolveOffers($cartItems);

		$offerDiscount = $offerData['discount'] ?? 0;

		$offers = $offerData['offer'] ? collect([$offerData['offer']]) : collect();

		$couponDiscount = session('coupon.discount', 0);

        $priorityValidation = $this->priorityService->validate($cartItems);
        $prioritySelected = session('priority_service', false) && $priorityValidation['eligible'];

		$totals = $this->cartService->calculateTotals(
			$cartItems,
			$offerDiscount,
			$couponDiscount,
            $prioritySelected ? $priorityValidation['priorityFee'] : 0
		);

		return view('pages.checkout',[
			'cartItems' => $cartItems,
			'offers' => $offers,
			'offerDiscount' => $offerDiscount,
			'couponDiscount' => $couponDiscount,
			'discount' => $offerDiscount + $couponDiscount,
			'shipping' => $totals['shippingCharge'],
			'vatPercent' => $totals['vatPercent'],
			'vatAmount' => $totals['vatAmount'],
			'grandTotal' => $totals['finalTotal'],
			'finalTotal' => $totals['finalTotal'],
			'subtotal' => $totals['cartTotal'],
            'subtotalAfterDiscount' => $totals['subtotalAfterDiscount'],
            'priorityValidation' => $priorityValidation,
            'prioritySelected' => $prioritySelected,
            'priorityFee' => $totals['priorityFee']
		]);
	}
   private function getCartItems()
	{
		if(auth()->check()){
			return Cart::with('product')
				->where('user_id',auth()->id())
				->get();
		}

		return Cart::with('product')
			->whereNull('user_id')
			->where('session_id',session()->getId())
			->get();
	}
	 /*
    |--------------------------------------------------------------------------
    | RESOLVE BEST OFFER
    |--------------------------------------------------------------------------
    */

    private function resolveOffers($cartItems, ?string $email = null, ?int $userId = null)
	{
		$cartTotal = 0;
		$productDiscount = 0;

		foreach ($cartItems as $item) {

			$price = $item->custom_price !== null
                ? (float) $item->custom_price
                : CartService::addVat((float) ($item->product->price ?? 0));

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

        $resolvedUserId = $userId ?? (auth()->check() ? auth()->id() : null);
        $resolvedEmail = $email ?? (auth()->check() ? auth()->user()?->email : session('checkout_email'));
        $isFirstOrder = $this->isFirstOrder($resolvedEmail, $resolvedUserId);

		$query = Offer::where('auto_apply', 1)
			->where('is_active', 1)
			->where('applicability', 'cart')
			->where(function ($q) use ($cartTotal) {
				$q->whereNull('min_order_value')
				  ->orWhere('min_order_value', '<=', $cartTotal);
			});

		if ($isFirstOrder) {
			$query->where('slug', 'joining-offer');
		} else {
			$query->where('type', '!=', 'joining');
		}

		$cartOffers = $query->get();

		$bestDiscount = 0;
		$bestOffer = null;

		foreach ($cartOffers as $offer) {
			if ($offer->type == 'joining') {
				if (!$this->isFirstOrder($resolvedEmail, $resolvedUserId)) {
					continue;
				}
			}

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

    private function isFirstOrder(?string $email, ?int $userId = null): bool
    {
        return $this->offerService->isFirstOrder($email, $userId);
    }

    public function createPaymentIntent(Request $request)
    {
        $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'country' => ['required', 'in:GB'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'zipcode' => ['required', 'regex:/^(GIR ?0AA|[A-Z]{1,2}[0-9][0-9A-Z]? ?[0-9][A-Z]{2})$/i'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email'],
        ]);

        Stripe::setApiKey(config('services.stripe.secret'));
        $cartItems = $this->getCartItems();
        $offerData = $this->resolveOffers($cartItems, $request->email);
        $couponDiscount = session('coupon.discount', 0);
        $priorityValidation = $this->priorityService->validate($cartItems, $request->zipcode);
        $prioritySelected = $request->boolean('priority_service') && $priorityValidation['eligible'];

        if ($request->boolean('priority_service') && ! $priorityValidation['eligible']) {
            return response()->json([
                'message' => $priorityValidation['reason'],
                'priority' => $priorityValidation,
            ], 422);
        }

        session()->put('priority_service', $prioritySelected);

        $totals = $this->cartService->calculateTotals(
            $cartItems,
            $offerData['discount'] ?? 0,
            $couponDiscount,
            $prioritySelected ? $priorityValidation['priorityFee'] : 0
        );
$country = strtolower(trim($request->country));

$currency = match ($country) {
    'gb', 'united kingdom', 'uk', 'england', 'scotland', 'wales' => 'gbp',
    'ireland', 'republic of ireland'                       => 'eur',
    default                                                 => 'gbp', // fallback
};
        $intent = PaymentIntent::create([
            'amount' => (int) round($totals['finalTotal'] * 100),
            'currency' => $currency,
			'description' => 'Order payment for Decora Blinds', // REQUIRED FOR INDIA EXPORTS

           
			'shipping' => [
				'name' => $request->first_name . ' ' . $request->last_name,
				'address' => [
					'line1' => $request->address,
					'city' => $request->city,
					'postal_code' => $request->zipcode,
					'country' => $request->country, // Example: "IN"
				],
			],

			'metadata' => [
				'customer_email' => $request->email,
				'customer_phone' => $request->phone,
                'priority_service' => $prioritySelected ? 'yes' : 'no',
                'priority_dispatch_date' => $prioritySelected ? $priorityValidation['dispatchDate'] : '',
			],

			'payment_method_types' => ['card'],
        ]);

        return response()->json([
            'clientSecret' => $intent->client_secret,
            'amount' => $totals['finalTotal'],
            'priority' => $priorityValidation,
        ]);
    }

    public function process(Request $request)
    {
        $request->validate([
            'first_name' => 'required',
            'last_name' => 'required',
            'country' => ['required', 'in:GB'],
            'address' => 'required',
            'city' => 'required',
            'state' => 'nullable',
            'zipcode' => ['required', 'regex:/^(GIR ?0AA|[A-Z]{1,2}[0-9][0-9A-Z]? ?[0-9][A-Z]{2})$/i'],
            'phone' => 'nullable',
            'email' => 'nullable|email',
            'payment_intent_id' => 'required'
        ]);

        $initialUserId = auth()->check() ? auth()->id() : null;
        $requestSessionId = $request->session_id;
        $currentSessionId = session()->getId();
        $primarySessionId = $requestSessionId ?: $currentSessionId;
        $sessionIds = array_values(array_unique(array_filter([$requestSessionId, $currentSessionId])));

        $cartItems = Cart::with('product.category')
            ->where(function ($q) use ($primarySessionId, $initialUserId) {
                if ($initialUserId) {
                    $q->where('user_id', $initialUserId);
                } else {
                    $q->whereNull('user_id')
                      ->where('session_id', $primarySessionId);
                }
            })
            ->get();

        if ($cartItems->isEmpty()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Your cart is empty.'], 422);
            }

            return redirect('/cart')->with('error', 'Your cart is empty');
        }

        $priorityValidation = $this->priorityService->validate($cartItems, $request->zipcode);
        $prioritySelected = $request->boolean('priority_service') && $priorityValidation['eligible'];

        if ($request->boolean('priority_service') && ! $priorityValidation['eligible']) {
            return response()->json([
                'message' => $priorityValidation['reason'],
                'priority' => $priorityValidation,
            ], 422);
        }

        $couponDiscount = session('coupon.discount', 0);
        $couponCode = session('coupon.code');

        $userToLogin = null;
        $welcomeEmailPayload = null;

        $order = DB::transaction(function () use (
            $request,
            $initialUserId,
            $sessionIds,
            $cartItems,
            $priorityValidation,
            $prioritySelected,
            $couponDiscount,
            $couponCode,
            &$userToLogin,
            &$welcomeEmailPayload
        ) {
            $userId = $initialUserId;

            if (!$userId && $request->filled('email')) {
                $existing = User::where('email', $request->email)->first();

                if ($existing) {
                    $userToLogin = $existing;
                    $userId = $existing->id;
                } else {
                    $plainPassword = Str::random(10);

                    $user = User::create([
                        'name' => $request->first_name . ' ' . $request->last_name,
                        'email' => $request->email,
                        'password' => bcrypt($plainPassword),
                    ]);

                    $joiningOffer = Offer::where('slug', 'joining-offer')->first();

                    $userToLogin = $user;
                    $userId = $user->id;
                    $welcomeEmailPayload = [
                        'user' => $user,
                        'password' => $plainPassword,
                        'offerTitle' => $joiningOffer->title ?? '',
                    ];
                }
            }

            $offerData = $this->resolveOffers($cartItems, $request->email, $userId);
            $offerDiscount = $offerData['discount'];
            $offers = $offerData['offer'] ? collect([$offerData['offer']]) : collect();

            $totals = $this->cartService->calculateTotals(
                $cartItems,
                $offerDiscount,
                $couponDiscount,
                $prioritySelected ? $priorityValidation['priorityFee'] : 0
            );

            $subtotal = $totals['cartTotal'];
            $vatPercent = $totals['vatPercent'];
            $vatAmount = $totals['vatAmount'];
            $shipping = $totals['shippingCharge'];
            $finalTotal = $totals['finalTotal'];
            $priorityFee = $totals['priorityFee'];
            $totalDiscount = $offerDiscount + $couponDiscount;

            $address = CustomerAddress::create([
                'user_id' => $userId,
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'country' => $request->country,
                'address' => $request->address,
                'apartment' => $request->apartment,
                'city' => $request->city,
                'state' => $request->state,
                'zipcode' => $request->zipcode,
            ]);

            $order = Order::create([
                'customer_id' => $address->id,
                'user_id' => $userId,
                'order_number' => 'ORD-TMP-' . Str::uuid(),

                'subtotal' => $subtotal,
                'vat_percent' => $vatPercent,
                'vat_amount' => $vatAmount,

                'total' => $subtotal - $offerDiscount,
                'shipping' => $shipping,

                'grand_total' => $finalTotal,
                'priority_service' => $prioritySelected,
                'priority_fee' => $priorityFee,
                'priority_dispatch_date' => $prioritySelected ? $priorityValidation['dispatchDate'] : null,
                'priority_cutoff_met' => $prioritySelected ? $priorityValidation['cutoffMet'] : null,

                'payment_status' => 'paid',
                'payment_method' => 'stripe',
                'stripe_payment_id' => $request->payment_intent_id,

                'coupon_code' => $couponCode,
                'offer_discount' => $offerDiscount,
                'offer_id' => json_encode($offers->pluck('id')),
                'discount_amount' => $totalDiscount,
            ]);

            $order->order_number = 'ORD-' . $order->id;
            $order->save();

            foreach ($cartItems as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'custom_attribute' => json_encode($item->custom_attributes),
                    'quantity' => $item->quantity,
                    'price' => $item->custom_price !== null
                        ? (float) $item->custom_price
                        : CartService::addVat((float) ($item->product->price ?? 0)),
                ]);
            }

            Cart::where(function ($q) use ($userId, $sessionIds) {
                if ($userId) {
                    $q->where('user_id', $userId);
                    if (!empty($sessionIds)) {
                        $q->orWhere(function ($guestQ) use ($sessionIds) {
                            $guestQ->whereNull('user_id')
                                   ->whereIn('session_id', $sessionIds);
                        });
                    }
                } elseif (!empty($sessionIds)) {
                    $q->whereNull('user_id')
                      ->whereIn('session_id', $sessionIds);
                }
            })->delete();

            CartSession::where(function ($q) use ($userId, $sessionIds) {
                if ($userId) {
                    $q->where('user_id', $userId);
                    if (!empty($sessionIds)) {
                        $q->orWhereIn('session_id', $sessionIds);
                    }
                } elseif (!empty($sessionIds)) {
                    $q->whereIn('session_id', $sessionIds);
                }
            })->update(['recovered' => 1]);

            if ($couponCode) {
                $coupon = \App\Models\Coupon::where('code', $couponCode)->first();

                if ($coupon) {
                    DB::table('coupon_usages')->insert([
                        'coupon_id' => $coupon->id,
                        'user_id' => $userId,
                        'order_id' => $order->id,
                        'created_at' => now(),
                    ]);

                    $coupon->increment('used_count');
                }
            }

            return $order;
        });

        if ($userToLogin && !auth()->check()) {
            Auth::login($userToLogin);
        }

        session()->forget(['coupon', 'priority_service']);

        $fileName = "EDI-EASY02-{$order->id}.xml";
        $yearMonth = ($order->created_at ?? now())->format('Y/m');
        $folder = "order_xml/{$yearMonth}";
        $backupFolder = "order_xml_backup/{$yearMonth}";
        $localPath = "{$folder}/{$fileName}";

        try {
            $generatedXml = $this->buildOrderXml(
                $order,
                $cartItems,
                $request,
                $prioritySelected,
                $priorityValidation,
                $fileName
            );

            Storage::disk('public')->put($localPath, $generatedXml);
            Storage::disk('public')->put("{$backupFolder}/{$fileName}", $generatedXml);

            $order->update([
                'decora_status' => 'queued',
                'decora_xml_file' => $fileName,
                'decora_error' => null,
            ]);

            SendOrderXmlToDecora::dispatch($order->id, $localPath, $fileName)->afterCommit();
        } catch (Throwable $e) {
            $order->update([
                'decora_status' => 'failed',
                'decora_xml_file' => $fileName,
                'decora_error' => $e->getMessage(),
            ]);

            Log::error('Failed to generate or queue Decora order XML.', [
                'order_id' => $order->id,
                'local_path' => $localPath,
                'error' => $e->getMessage(),
            ]);
        }

        $this->sendCheckoutEmails($order, $request, $welcomeEmailPayload);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'redirect_url' => route('checkout.success'),
            ]);
        }

        return redirect()->route('checkout.success');
    }

    private function buildOrderXml(
        Order $order,
        $cartItems,
        Request $request,
        bool $prioritySelected,
        array $priorityValidation,
        string $fileName
    ): string {
        $priorityDispatch = $prioritySelected && ($priorityValidation['supplierPriorityEnabled'] ?? false);

        return $this->ediXmlBuilder->build(
            $order,
            $cartItems,
            [
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'address' => $request->address,
                'apartment' => $request->apartment,
                'city' => $request->city,
                'state' => $request->state,
                'country' => $request->country,
                'zipcode' => $request->zipcode,
            ],
            $priorityDispatch,
            $fileName
        );
    }

    private function sendCheckoutEmails(Order $order, Request $request, ?array $welcomeEmailPayload): void
    {
        $customerName = trim($request->first_name . ' ' . $request->last_name);

        if ($welcomeEmailPayload && !empty($welcomeEmailPayload['user']?->email)) {
            try {
                Mail::to($welcomeEmailPayload['user']->email)->send(
                    new WelcomeNewUserMail(
                        $welcomeEmailPayload['user'],
                        $welcomeEmailPayload['password'],
                        $welcomeEmailPayload['offerTitle'],
                        'No Code Required, Offer will be auto applied'
                    )
                );
            } catch (Throwable $e) {
                Log::error('Failed to send welcome email after checkout.', [
                    'order_id' => $order->id,
                    'email' => $welcomeEmailPayload['user']->email,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $recipientEmail = $request->filled('email')
            ? trim((string) $request->email)
            : ($order->user?->email ?? $order->customerAddress?->email ?? auth()->user()?->email);

        if (empty($recipientEmail)) {
            return;
        }

        $templateData = OrderEmailContextService::forOrder($order, $customerName);

        $this->sendTemplateOrFallbackEmail(
            recipientEmail: $recipientEmail,
            templateKey: 'payment_confirmation',
            templateData: $templateData,
            fallbackSubject: "Payment Receipt for {$templateData['order_number']} ({$templateData['order_total_formatted']}) | {$templateData['company_name']}",
            fallbackBody: sprintf(
                '<div style="font-family:Arial,Helvetica,sans-serif;max-width:640px;margin:0 auto;color:#111827;line-height:1.6;">'
                . '<h2>Payment Received</h2>'
                . '<p>Hello %s,</p>'
                . '<p>We have successfully received your payment of <strong>%s</strong> for order <strong>%s</strong> (Order ID #%s).</p>'
                . '%s'
                . '<p style="margin:20px 0;"><a href="%s" style="display:inline-block;padding:12px 20px;background:#111827;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:bold;">Track Your Order</a></p>'
                . '<p>Thank you,<br><strong>%s</strong></p>'
                . '</div>',
                e($templateData['customer_name']),
                e($templateData['order_total_formatted']),
                e($templateData['order_number']),
                e((string) $order->id),
                $templateData['order_summary'],
                e($templateData['track_url']),
                e($templateData['company_name'])
            ),
            orderId: $order->id
        );

        $this->sendTemplateOrFallbackEmail(
            recipientEmail: $recipientEmail,
            templateKey: 'order_confirmation',
            templateData: $templateData,
            fallbackSubject: "Order Confirmed: {$templateData['order_number']} | {$templateData['company_name']}",
            fallbackBody: sprintf(
                '<div style="font-family:Arial,Helvetica,sans-serif;max-width:640px;margin:0 auto;color:#111827;line-height:1.6;">'
                . '<h2>Thank you for your order, %s!</h2>'
                . '<p>Your order <strong>%s</strong> (Order ID #%s) placed on <strong>%s</strong> has been confirmed.</p>'
                . '%s'
                . '<p style="margin:20px 0;"><a href="%s" style="display:inline-block;padding:12px 20px;background:#111827;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:bold;">Track Your Order</a></p>'
                . '<p>Regards,<br><strong>%s</strong></p>'
                . '</div>',
                e($templateData['customer_name']),
                e($templateData['order_number']),
                e((string) $order->id),
                e($templateData['order_date']),
                $templateData['order_summary'],
                e($templateData['track_url']),
                e($templateData['company_name'])
            ),
            orderId: $order->id
        );
    }

    private function sendTemplateOrFallbackEmail(
        string $recipientEmail,
        string $templateKey,
        array $templateData,
        string $fallbackSubject,
        string $fallbackBody,
        int $orderId
    ): void {
        $rendered = EmailTemplateService::render($templateKey, $templateData);

        if (!$rendered) {
            Log::warning('Email template missing or inactive; sending fallback checkout email.', [
                'template_key' => $templateKey,
                'order_id' => $orderId,
            ]);

            $rendered = [
                'subject' => $fallbackSubject,
                'body' => $fallbackBody,
            ];
        }

        try {
            Mail::to($recipientEmail)->send(
                new DynamicEmail($rendered['subject'], $rendered['body'])
            );
        } catch (Throwable $e) {
            Log::error('Failed to send checkout confirmation email.', [
                'template_key' => $templateKey,
                'order_id' => $orderId,
                'email' => $recipientEmail,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function success()
    {
        return view('pages.checkout-success');
    }

    public function failure()
    {
        return view('pages.checkout-failed');
    }
	private function getAutoOffer($cartTotal)
	{
		$offers = \App\Models\Offer::where('auto_apply', 1)
			->where('is_active', 1)
			->where(function ($q) use ($cartTotal) {
				$q->Where('min_order_value', '<=', $cartTotal);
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
			->get();

		return $offers->filter(function ($offer) {
			return $this->isOfferUsable($offer);
		});
	}
	private function applyOffer($cartTotal, $offer)
	{
		if (!$offer) return 0;

		if ($offer->type === 'percentage') {
			return ($cartTotal * $offer->value) / 100;
		}

		return $offer->value;
	}
	private function isOfferUsable($offer)
	{
		$query = \DB::table('offer_usages')
			->where('offer_id', $offer->id);

		if (auth()->check()) {
			$query->where('user_id', auth()->id());
		} else {
			//$query->where('session_id', session()->getId());
		}

		$usageCount = $query->count();

		if ($offer->usage_limit_per_user &&
			$usageCount >= $offer->usage_limit_per_user) {
			return false;
		}

		return true;
	}
}
