<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\PaymentIntent;
use App\Models\Product;
use App\Models\Cart;
use App\Models\User;
use App\Models\Order;
use App\Models\Offer;
use App\Models\OrderItem;
use App\Models\OptionValue;
use App\Models\CartSession;
use App\Models\OptionType;
use App\Models\CustomerAddress;
use Illuminate\Support\Str;
use App\Services\EmailTemplateService;
use App\Mail\DynamicEmail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use App\Mail\WelcomeNewUserMail;
use App\Services\CartService;
use App\Services\PriorityService;
use Illuminate\Support\Facades\Auth;

class CheckoutController extends Controller
{
	protected $cartService;
    protected $priorityService;

	public function __construct(CartService $cartService, PriorityService $priorityService)
	{
		$this->cartService = $cartService;
        $this->priorityService = $priorityService;
	}
	public function index()
	{
		$cartItems = $this->getCartItems();

		if ($cartItems->isEmpty()) {
			return redirect('/cart')->with('error','Your cart is empty');
		}

		//$offerData = $this->resolveOffers($cartItems);

	   $offerData = $this->resolveOffers($cartItems);

		// âœ… FIX HERE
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

    private function resolveOffers($cartItems)
	{
		$cartTotal = 0;
		$productDiscount = 0;

		foreach ($cartItems as $item) {

			$price = $item->custom_price ?? ($item->product->price ?? 0);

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

        Stripe::setApiKey(env('STRIPE_SECRET'));
        $cartItems = $this->getCartItems();
        $offerData = $this->resolveOffers($cartItems);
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

    $validated = $request->validate([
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

    $userId = auth()->check() ? auth()->id() : null;

    /*
    |--------------------------------------------------------------------------
    | USER CREATION / LOGIN
    |--------------------------------------------------------------------------
    */
$sessionId = $request->session_id ?? session()->getId();

$cartItems = Cart::with('product')
    ->where(function ($q) use ($sessionId, $userId) {
        if ($userId) {
            $q->where('user_id', $userId);
        } else {
            $q->whereNull('user_id')
              ->where('session_id', $sessionId);
        }
    })
    ->get();

    $priorityValidation = $this->priorityService->validate($cartItems, $request->zipcode);
    $prioritySelected = $request->boolean('priority_service') && $priorityValidation['eligible'];

    if ($request->boolean('priority_service') && ! $priorityValidation['eligible']) {
        return response()->json([
            'message' => $priorityValidation['reason'],
            'priority' => $priorityValidation,
        ], 422);
    }
    if (!auth()->check() && $request->email) {

        $existing = User::where('email',$request->email)->first();

        if($existing){

            Auth::login($existing);
            $userId = $existing->id;

        }else{

            $plainPassword = Str::random(10);

            $user = User::create([
                'name' => $request->first_name.' '.$request->last_name,
                'email' => $request->email,
                'password' => bcrypt($plainPassword),
            ]);

            $offer = Offer::where('slug','joining-offer')->first();

            Mail::to($user->email)->send(
                new WelcomeNewUserMail(
                    $user,
                    $plainPassword,
                    $offer->title ?? '',
                    "No Code Required, Offer will be auto applied"
                )
            );

            Auth::login($user);

            $userId = $user->id;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ADDRESS
    |--------------------------------------------------------------------------
    */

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

    /*
    |--------------------------------------------------------------------------
    | CART ITEMS
    |--------------------------------------------------------------------------
    */


//dd($cartItems);
  //  $cartItems = $this->getCartItems();
//	echo "<pre>";print_r($cartItems);exit;

    /*
    |--------------------------------------------------------------------------
    | XML GENERATION (UNCHANGED)
    |--------------------------------------------------------------------------
    */

   
$lastOrderId = Order::max('id'); // null if no orders exist
$lastOrderId = $lastOrderId + 1;
$file_name = "EDI-EASY02-{$lastOrderId}.xml";

	$generated_xml  = "<?xml version='1.0' encoding='utf-8'?>
<Transfer>";
$generated_xml .= '<TEDISenderInformation_Details 
     CompAccCode_="EASY02" 
        CompanyName_="Fashion Blinds" 
    FileTransfName_="'.$file_name.'"
    CreateDate_="' . date('d/m/Y') . '">';

$generated_xml .= '<TEDIOrderHeader_Details 
    PurchaseOrderNumber_="' . $lastOrderId . '" 
    PurchaseOrderReference_="ORD-' . $lastOrderId . '">';

if ($prioritySelected && $priorityValidation['supplierPriorityEnabled']) {
    $generated_xml .= '<PriorityService>true</PriorityService>';
    $generated_xml .= '<PriorityDispatchDate>' . htmlspecialchars($priorityValidation['dispatchDate']) . '</PriorityDispatchDate>';
}

foreach ($cartItems as $c) {

    $product = Product::findOrFail($c->product_id);

    // Decode JSON as ARRAY
    $custom_attributes = $c->custom_attributes;
	$width = (float) ($custom_attributes['Width'] ?? 0);
	$drop  = (float) ($custom_attributes['Height'] ?? 0);

	$unit = strtolower($custom_attributes['Unit'] ?? 'mm');

	// convert only if cm
	if ($unit === 'cm') {
		$width *= 10;
		$drop  *= 10;
	}
    $measure = (($custom_attributes['Installation Method'] ?? '') === 'recess')
        ? 'Recess'
        : 'Blindsize';

    // ---------- OPTIONS ----------
    $optionsXml = '';
$selectedOptions = $custom_attributes['Selected Options'] ?? [];
$categoryId = $product->category_id;
$optionTypes = OptionType::where('category_id', $categoryId)->get();

foreach ($optionTypes as $type) {

    $optionName = $type->name;

    $optionData = $selectedOptions[$optionName] ?? null;

    /*
    |--------------------------------------------------------------------------
    | 1ï¸âƒ£ ID exists â†’ selected option with code
    |--------------------------------------------------------------------------
    */
    if (!empty($optionData['id'])) {

        $optionValue = OptionValue::find($optionData['id']);

        if (!$optionValue) continue;

        $optionsXml .= '<TEDIOptionList_Details 
            OptionName_="' . htmlspecialchars($optionName) . '" 
            Choice_="' . htmlspecialchars($optionData['value']) . '" 
            ChoiceCode_="' . htmlspecialchars($optionValue->fabric_code) . '" 
        />';
    }

    /*
    |--------------------------------------------------------------------------
    | 2ï¸âƒ£ Name exists but no ID â†’ manual value
    |--------------------------------------------------------------------------
    */
    elseif (!empty($optionData['value'])) {

        $optionsXml .= '<TEDIOptionList_Details 
            OptionName_="' . htmlspecialchars($optionName) . '" 
            Choice_="' . htmlspecialchars($optionData['value']) . '" 
        />';
    }

    /*
    |--------------------------------------------------------------------------
    | 3ï¸âƒ£ Not selected â†’ use default
    |--------------------------------------------------------------------------
    */
    else {

        $defaultValue = OptionValue::where('option_type_id', $type->id)
                        ->where('is_default', 1)
                        ->first();

        if (!$defaultValue) continue;

        $optionsXml .= '<TEDIOptionList_Details 
            OptionName_="' . htmlspecialchars($optionName) . '" 
            Choice_="' . htmlspecialchars($defaultValue->value) . '" 
            ChoiceCode_="' . htmlspecialchars($defaultValue->fabric_code) . '" 
        />';
    }
}
if($categoryId == 49){
	 $optionData = $selectedOptions['VeluxCode_'] ?? null;

	 $veluxCode = htmlspecialchars($optionData['value']) ;
}

$zipcode = trim($request->zipcode);
// remove spaces
  
$part1 = substr($zipcode, 0, 3);
$part2 = substr($zipcode, 3);
    // ---------- ORDER DETAILS ----------
    $generated_xml .= '<TEDIOrderDetails_Details 
        CustomerOrderReference_="EASY02-'.$lastOrderId.'"
        IsDirectDeliveryBySupplier_="True"
        MeasureName_="' . $measure . '"
        MetricMeasurement_="0"
        BlindTypeDescription_="' . htmlspecialchars($product->category->name)  . '"
        BlindTypeCode_="' . htmlspecialchars($product->blind_type_code) . '"
        FabricDescription_="' . htmlspecialchars($product->name) . '"
        FabricCode_="' . htmlspecialchars($product->fabric_code) . '"
        Width_="' . htmlspecialchars($width ?? 0) . '"
        Drop_="' . htmlspecialchars($drop ?? 0) . '"
        WidthDisplay_="' . htmlspecialchars($width ?? 0) . '"
        DropDisplay_="' . htmlspecialchars($drop ?? 0) . '"
        NumberOfVanes_="0"
        Location_=""
        Quantity_="' . $c->quantity . '"
        DelFirstName_="' . htmlspecialchars($request->first_name) . '"
        DelLastName_="' . htmlspecialchars($request->last_name) . '"
        DelEmail_="' . htmlspecialchars($request->email) . '"
        DelPhone_="' . htmlspecialchars($request->phone) . '"
        DelLine1_="' . htmlspecialchars($request->address) . '"
        DelLine2_="' . htmlspecialchars($request->apartment) . '"
        DelCity_="' . htmlspecialchars($request->city) . '"
        DelState_="' . htmlspecialchars($request->state) . '"
        DelCountry_="' . htmlspecialchars($request->country) . '"
        DelPostCodePart1_="' . htmlspecialchars($part1) . '"
		DelPostCodePart2_="' . htmlspecialchars($part2) . '"
        OrderDeliveryCompany_=""
        NumberOfPanels_="0"
		VeluxCode_="'.htmlspecialchars( $veluxCode ?? 0).'"
        SpecialInstructions_="">';

    // Inject options XML
    $generated_xml .= $optionsXml;

    $generated_xml .= '</TEDIOrderDetails_Details>';
}

$generated_xml .= '</TEDIOrderHeader_Details>';
$generated_xml .= '</TEDISenderInformation_Details>';
$generated_xml .= '</Transfer>';
$folder = 'order_xml/' . date('Y/m');
$backupFolder = 'order_xml_backup/' . date('Y/m');
// Save into storage/app/public/
Storage::disk('public')->put($folder . '/' . $file_name, $generated_xml);
Storage::disk('public')->put($backupFolder . '/' . $file_name, $generated_xml);

// correct path for FTP upload
$localFile = storage_path('app/public/' . $folder . '/' . $file_name);

if (!file_exists($localFile)) {
    throw new \Exception("Local XML file not found at: {$localFile}");
}

// -----------------------------
// 3. FTP upload (Laravel way)
// -----------------------------

$uploaded = Storage::disk('ftp_decora')->put(
    $file_name,
    file_get_contents($localFile)
);

if (!$uploaded) {
    throw new \Exception('FTP upload failed');
}
    // ðŸ”¹ XML code remains exactly same as your original
    // (I did NOT modify anything here)

    /*
    |--------------------------------------------------------------------------
    | CALCULATE TOTALS USING CARTSERVICE
    |--------------------------------------------------------------------------
    */

    $offerData = $this->resolveOffers($cartItems);

    $offerDiscount = $offerData['discount'];
    $offers = $offerData['offer'] ? collect([$offerData['offer']]) : collect();

    $couponDiscount = session('coupon.discount',0);
    $couponCode = session('coupon.code');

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

    /*
    |--------------------------------------------------------------------------
    | CREATE ORDER
    |--------------------------------------------------------------------------
    */

    $order = Order::create([
        'customer_id' => $address->id,
        'user_id' => $userId,
        'order_number' => 'ORD-'.time(),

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

    /*
    |--------------------------------------------------------------------------
    | SAVE ORDER ITEMS
    |--------------------------------------------------------------------------
    */

    foreach($cartItems as $item){

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $item->product_id,
            'custom_attribute' => json_encode($item->custom_attributes),
            'quantity' => $item->quantity,
            'price' => $item->custom_price
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | CLEAR CART
    |--------------------------------------------------------------------------
    */

    if(auth()->check()){

        Cart::where('user_id',auth()->id())->delete();

    }else{

        Cart::whereNull('user_id')
            ->where('session_id',session()->getId())
            ->delete();
    }

    CartSession::where(function($q){

        if(auth()->check()){
            $q->where('user_id',auth()->id());
        }else{
            $q->where('session_id',session()->getId());
        }

    })->update(['recovered'=>1]);

    /*
    |--------------------------------------------------------------------------
    | COUPON USAGE
    |--------------------------------------------------------------------------
    */

    if($couponCode){

        $coupon = \App\Models\Coupon::where('code',$couponCode)->first();

        if($coupon){

            \DB::table('coupon_usages')->insert([
                'coupon_id'=>$coupon->id,
                'user_id'=>auth()->id(),
                'order_id'=>$order->id,
                'created_at'=>now()
            ]);

            $coupon->increment('used_count');
        }
    }

    session()->forget('coupon');

    /*
    |--------------------------------------------------------------------------
    | EMAILS
    |--------------------------------------------------------------------------
    */

    $template = EmailTemplateService::render('payment_confirmation',[
        'order_id'=>$order->id,
        'customer_name'=>$request->first_name.' '.$request->last_name,
        'company_name'=>"Blinds Market",
        'company_address'=>"London, UK"
    ]);

    if($template){

        Mail::to($request->email)->send(
            new DynamicEmail($template['subject'],$template['body'])
        );
    }

    $template1 = EmailTemplateService::render('order_confirmation',[
        'order_id'=>$order->id,
        'customer_name'=>$request->first_name.' '.$request->last_name,
        'company_name'=>"Blinds Market",
        'company_address'=>"London, UK"
    ]);

    if($template1){

        Mail::to($request->email)->send(
            new DynamicEmail($template1['subject'],$template1['body'])
        );
    }

    return redirect()->route('checkout.success');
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
