<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\User\UserAccountController;
use App\Http\Controllers\SearchController;

use Illuminate\Support\Facades\Artisan;
use App\Services\EmailTemplateService;
use App\Services\OrderEmailContextService;
use App\Mail\DynamicEmail;
use App\Http\Controllers\CartRecoveryController;
use App\Http\Controllers\PriorityController;

Route::get('/recover-cart/{session_id}', [CartRecoveryController::class, 'recover'])->name('cart.recover');
	
Route::get('/test-email', function () {  

    $order = (object) ['id' => 1234];

    $template = EmailTemplateService::render('payment_confirmation', [
        'order_id' => $order->id,
        'order_number' => 'ORD-1234',
        'order_reference' => 'ORD-1234',
        'order_date' => now()->format('d M Y, H:i'),
        'order_total' => '149.00',
        'order_total_formatted' => '£149.00',
        'payment_method' => 'Card',
        'payment_reference' => 'pi_test_1234',
        'order_summary' => '<p><strong>Order:</strong> ORD-1234 &mdash; Sample Roller Blind (120cm x 150cm) &mdash; £149.00</p>',
        'order_url' => route('user.orders'),
        'track_url' => route('track'),
        'customer_name' => 'Test User',
        'company_name' => 'Blinds Market',
        'company_address' => 'London, UK',
    ]);

    if ($template) {
        Mail::to('tech.ssts@gmail.com')->send(
            new DynamicEmail($template['subject'], $template['body'])
        );
    }

    return "Email sent (if no error shown).";
});
Route::get('/global-search', [SearchController::class, 'globalSearch'])
    ->name('global.search');
// Public routes
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/brand_detail', [PageController::class, 'brand_detail'])->name('brand_detail');
Route::get('/careers', [PageController::class, 'careers'])->name('careers');
Route::get('/cart', [PageController::class, 'cart'])->name('cart');
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/offer', [PageController::class, 'offer'])->name('offer');
//Route::get('/privacy-policy', [PageController::class, 'privacy_policy'])->name('privacy-policy');
//Route::get('/privacy-policy', [PageController::class, 'privacy_policy'])->name('privacy-policy');
Route::get('/product-list', [PageController::class, 'products'])->name('product-list');
Route::get('/product-detial', [PageController::class, 'product-detial'])->name('product-detial');
Route::get('/product/{id}', [PageController::class, 'product_detial'])->name('product.detail');
Route::get('/category/{id}', [PageController::class, 'category'])->name('category.detail');
Route::get('/thank-you', [PageController::class, 'thank-you'])->name('thank-you');
Route::get('/wishlist', [PageController::class, 'wishlist'])->name('wishlist');
Route::match(['get', 'post'], '/track', [PageController::class, 'track'])->name('track');
Route::get('/track/order/{order}', [PageController::class, 'trackOrder'])
    ->middleware('signed')
    ->name('track.order');
Route::middleware('guest')->get('/login', [AuthController::class, 'showLoginForm'])->name('login.form');
Route::get('/filter', [PageController::class, 'filter'])->name('products.filter');
Route::get('/products', [PageController::class, 'products'])->name('products');
Route::post('/get-price', [PageController::class, 'getPrice'])->name('get.price');
Route::post('/kits-by-brand', [PageController::class, 'byBrand'])
    ->name('kits.by.brand');
Route::post('/kit-price', [PageController::class, 'getKitprice'])
    ->name('kits.price');
Route::get('/promotions/{slug}', [OfferController::class, 'show']);

Route::get('/{slug}', [PageController::class, 'show'])
    ->name('page.show');
Route::get('/page/how-to-install', [PageController::class, 'howtofit'])
    ->name('page.howtoinstall');
Route::get('/page/measuring', [PageController::class, 'measuring'])
    ->name('page.measuring');

Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');

Route::post('/add-to-cart/{id}', [CartController::class, 'addToCart'])->name('cart.add');
Route::post('/cart/update/{id}', [CartController::class, 'updateCart'])->name('cart.update');
Route::delete('/cart/remove/{id}', [CartController::class, 'removeFromCart'])->name('cart.remove');
Route::post('/priority/toggle', [PriorityController::class, 'toggle'])->name('priority.toggle');
Route::post('/priority/validate', [PriorityController::class, 'validateCart'])->name('priority.validate');
Route::post('/api/priority/validate', [PriorityController::class, 'validateCart']);
Route::post('/checkout/create-intent', [CheckoutController::class, 'createPaymentIntent']);
Route::post('/checkout/process', [CheckoutController::class, 'process'])->name('checkout.process');
Route::get('/checkout/success', [CheckoutController::class, 'success'])->name('checkout.success');
Route::get('/checkout/failure', [CheckoutController::class, 'failure'])->name('checkout.failure');
Route::post('/apply-coupon', [CartController::class, 'applyCoupon'])->name('apply.coupon');


// Authentication routes
Route::middleware('guest')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/register', [AuthController::class, 'register'])->name('register');
	Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])
    ->name('password.email');
	Route::post('/reset-password', [AuthController::class, 'reset'])
		->name('password.update');
	Route::get('/reset-password/{token}', function ($token) { 
		return view('auth.passwords.reset', ['token' => $token]);
	})->name('password.reset');

});

Route::middleware(['auth'])->prefix('account')->group(function () { 

    Route::get('/orders', [UserAccountController::class, 'orders'])
        ->name('user.orders');

    Route::get('/orders/{order}', [UserAccountController::class, 'orderShow'])
        ->name('user.orders.show');

    Route::get('/change-password', [UserAccountController::class, 'changePassword'])
        ->name('user.password.form');

    Route::post('/change-password', [UserAccountController::class, 'updatePassword'])
        ->name('user.password.update');
	 Route::get('/profile', [UserAccountController::class, 'editProfile'])->name('user.profile.edit');
    Route::post('/profile', [UserAccountController::class, 'updateProfile'])->name('user.profile.update');

});


Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
Route::get('/clear-cache', function () {
    Artisan::call('optimize:clear');
    return 'Cache cleared!';
});
