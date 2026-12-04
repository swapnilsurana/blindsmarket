<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\PriceTable;
use App\Models\PrioritySetting;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesCheckoutSchema;
use Tests\TestCase;

class VatInclusivePricingTest extends TestCase
{
    use CreatesCheckoutSchema;

    private Category $category;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCheckoutSchema();

        PrioritySetting::create([
            'enabled' => true,
            'fee' => 19.95,
            'cutoff_time' => '11:00:00',
            'countdown_enabled' => true,
            'postcode_exclusions' => 'BT',
            'dispatch_message' => 'Fast dispatch',
            'supplier_priority_enabled' => true,
        ]);

        $this->category = Category::create([
            'name' => 'Roller Blinds',
            'slug' => 'roller-blinds',
            'active' => true,
            'status' => true,
            'markup_type' => 'percent',
            'markup_value' => 10,
            'priority_enabled' => true,
            'priority_max_qty' => 10,
        ]);

        $this->product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Alabaster White',
            'slug' => 'alabaster-white',
            'price' => 0,
            'price_group' => 'A',
            'is_active' => true,
            'blind_type_code' => 'ROL',
            'fabric_code' => 'FAB01',
        ]);

        // Base £100.00 -> +10% category markup = £110.00 -> +20% VAT = £132.00
        PriceTable::create([
            'category_id' => $this->category->id,
            'price_group' => 'A',
            'width' => 1000,
            'drop' => 1000,
            'price' => 100.00,
            'unit' => 'mm',
            'is_active' => true,
        ]);

        // Next size: Base £150.00 -> +10% markup = £165.00 -> +20% VAT = £198.00
        PriceTable::create([
            'category_id' => $this->category->id,
            'price_group' => 'A',
            'width' => 1200,
            'drop' => 1200,
            'price' => 150.00,
            'unit' => 'mm',
            'is_active' => true,
        ]);

        // Kit row: Base £80.00 -> +10% markup = £88.00 -> +20% VAT = £105.60
        PriceTable::create([
            'category_id' => $this->category->id,
            'price_group' => 'A',
            'width' => null,
            'drop' => null,
            'price' => 80.00,
            'system_type' => 'VELUX',
            'code' => 'MK04',
            'is_active' => true,
        ]);
    }

    public function test_get_price_returns_markup_plus_20_percent_vat_for_exact_and_next_sizes(): void
    {
        $exactResponse = $this->postJson(route('get.price'), [
            'width' => 1000,
            'height' => 1000,
            'unit' => 'mm',
            'category_id' => $this->category->id,
            'price_group' => 'A',
            'product_id' => $this->product->id,
        ]);

        $exactResponse->assertOk()->assertJson([
            'success' => true,
            'price' => 132.00,
        ]);

        $nextSizeResponse = $this->postJson(route('get.price'), [
            'width' => 110,
            'height' => 110,
            'unit' => 'cm',
            'category_id' => $this->category->id,
            'price_group' => 'A',
            'product_id' => $this->product->id,
        ]);

        $nextSizeResponse->assertOk()->assertJson([
            'success' => true,
            'price' => 198.00,
        ]);
    }

    public function test_get_kit_price_returns_markup_plus_20_percent_vat(): void
    {
        $kit = PriceTable::where('code', 'MK04')->firstOrFail();

        $response = $this->postJson(route('kits.price'), [
            'kit_id' => (string) $kit->id,
            'product_id' => $this->product->id,
            'category_id' => $this->category->id,
        ]);

        $response->assertOk()->assertJson([
            'id' => $kit->id,
            'price' => 105.60,
        ]);
    }

    public function test_product_filter_returns_vat_inclusive_start_from_price_and_incl_vat_label(): void
    {
        // Lowest price row for this category/group is £80.00 (+10% markup = £88.00 -> +20% VAT = £105.60)
        $response = $this->getJson(route('products.filter', [
            'category_id' => $this->category->slug,
        ]));

        $response->assertOk();
        $html = $response->json('html');
        $this->assertStringContainsString('£105.60', $html);
        $this->assertStringContainsString('incl. VAT', $html);
    }

    public function test_product_detail_blade_displays_vat_inclusive_labels(): void
    {
        $blade = file_get_contents(resource_path('views/pages/product-detial.blade.php'));

        $this->assertNotFalse($blade);
        $this->assertStringContainsString('incl. VAT', $blade);
        $this->assertStringContainsString('CartService::addVat', $blade);
        $this->assertStringContainsString("product_id: '{{ \$product->id }}'", $blade);
    }

    public function test_cart_service_and_checkout_do_not_double_charge_vat_on_vat_inclusive_product_prices(): void
    {
        Storage::fake('public');
        Mail::fake();
        Queue::fake();

        $cartService = app(CartService::class);
        $sessionId = 'vat-checkout-session';

        // Product page returned £132.00 (incl. 20% VAT on £110.00 ex-VAT).
        Cart::create([
            'user_id' => null,
            'session_id' => $sessionId,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'custom_price' => 132.00,
            'custom_attributes' => ['Width' => 1000, 'Height' => 1000, 'Unit' => 'mm'],
        ]);

        $items = Cart::with('product')->where('session_id', $sessionId)->get();
        $totals = $cartService->calculateTotals($items);

        $this->assertEquals(132.00, $totals['cartTotal']);
        $this->assertEquals(14.00, $totals['shippingCharge']);
        $this->assertEquals(146.00, $totals['finalTotal']);
        $this->assertEquals(24.33, $totals['vatAmount']);

        $this->postJson(route('checkout.process'), [
            'first_name' => 'Emma',
            'last_name' => 'Watson',
            'country' => 'GB',
            'address' => '10 Downing Street',
            'city' => 'London',
            'zipcode' => 'SW1A 1AA',
            'email' => 'emma@example.com',
            'payment_intent_id' => 'pi_vat_132',
            'session_id' => $sessionId,
        ])->assertOk();

        $order = Order::firstOrFail();
        $this->assertEquals(132.00, (float) $order->subtotal);
        $this->assertEquals(14.00, (float) $order->shipping);
        $this->assertEquals(146.00, (float) $order->grand_total);
        $this->assertEquals(24.33, (float) $order->vat_amount);

        $checkoutBlade = file_get_contents(resource_path('views/pages/checkout.blade.php'));
        $cartBlade = file_get_contents(resource_path('views/pages/cart.blade.php'));
        $this->assertStringNotContainsString('id="vat_amount"', $checkoutBlade);
        $this->assertStringNotContainsString('id="vat_amount"', $cartBlade);
    }
}
