<?php

namespace Tests\Feature;

use App\Jobs\SendOrderXmlToDecora;
use App\Mail\DynamicEmail;
use App\Mail\WelcomeNewUserMail;
use App\Models\Cart;
use App\Models\CartSession;
use App\Models\Category;
use App\Models\CustomerAddress;
use App\Models\EmailTemplate;
use App\Models\Offer;
use App\Models\OptionType;
use App\Models\OptionValue;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PrioritySetting;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Concerns\CreatesCheckoutSchema;
use Tests\TestCase;

class CheckoutSftpFulfillmentTest extends TestCase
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
            'priority_enabled' => true,
            'priority_max_qty' => 10,
        ]);

        $this->product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Alabaster White',
            'slug' => 'alabaster-white',
            'price' => 120.00,
            'is_active' => true,
            'blind_type_code' => 'ROL',
            'fabric_code' => 'FAB01',
        ]);

        $optionType = OptionType::create([
            'category_id' => $this->category->id,
            'name' => 'Control Side',
            'type' => 'select',
        ]);

        OptionValue::create([
            'option_type_id' => $optionType->id,
            'value' => 'Right',
            'is_default' => true,
            'fabric_code' => 'RGT',
        ]);
    }

    public function test_checkout_persists_order_before_generating_matching_xml_and_dispatching_job(): void
    {
        Storage::fake('public');
        Mail::fake();
        Queue::fake();

        // Create a prior order so the new order gets ID >= 2 and verify IDs match rather than max()+1 guesses.
        $existingAddress = CustomerAddress::create([
            'first_name' => 'Seed',
            'last_name' => 'Customer',
            'email' => 'seed@example.com',
            'country' => 'GB',
            'address' => '1 Seed St',
            'city' => 'London',
            'zipcode' => 'E1 1AA',
        ]);
        Order::create([
            'customer_id' => $existingAddress->id,
            'order_number' => 'ORD-1',
            'subtotal' => 50,
            'vat_percent' => 20,
            'vat_amount' => 10,
            'total' => 50,
            'shipping' => 14,
            'grand_total' => 74,
            'payment_status' => 'paid',
            'payment_method' => 'stripe',
        ]);

        $sessionId = 'guest-session-order-xml';
        Cart::create([
            'user_id' => null,
            'session_id' => $sessionId,
            'product_id' => $this->product->id,
            'quantity' => 2,
            'custom_price' => 120.00,
            'custom_attributes' => [
                'Width' => 120,
                'Height' => 150,
                'Unit' => 'cm',
                'Installation Method' => 'recess',
                'Selected Options' => [],
            ],
        ]);

        EmailTemplate::create([
            'key' => 'payment_confirmation',
            'subject' => 'Payment received #{{order_id}}',
            'body' => 'Paid for #{{order_id}}',
            'is_active' => true,
        ]);
        EmailTemplate::create([
            'key' => 'order_confirmation',
            'subject' => 'Order confirmed #{{order_id}}',
            'body' => 'Order #{{order_id}} confirmed',
            'is_active' => true,
        ]);

        $response = $this->postJson(route('checkout.process'), [
            'first_name' => 'Alice',
            'last_name' => 'Smith',
            'country' => 'GB',
            'address' => '10 Downing Street',
            'city' => 'London',
            'state' => 'Greater London',
            'zipcode' => 'sw1a 1aa',
            'phone' => '07123456789',
            'email' => 'alice@example.com',
            'payment_intent_id' => 'pi_test_123',
            'session_id' => $sessionId,
        ]);

        $response->assertOk()->assertJson([
            'success' => true,
            'redirect_url' => route('checkout.success'),
        ]);

        $order = Order::latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame(2, $order->id);
        $this->assertSame('ORD-' . $order->id, $order->order_number);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
        ]);

        $yearMonth = $order->created_at->format('Y/m');
        $expectedFileName = "EDI-EASY02-{$order->id}.xml";
        $expectedPath = "order_xml/{$yearMonth}/{$expectedFileName}";
        $expectedBackupPath = "order_xml_backup/{$yearMonth}/{$expectedFileName}";

        Storage::disk('public')->assertExists($expectedPath);
        Storage::disk('public')->assertExists($expectedBackupPath);

        $xmlContent = Storage::disk('public')->get($expectedPath);
        $this->assertStringContainsString('FileTransfName_="' . $expectedFileName . '"', $xmlContent);
        $this->assertStringContainsString('PurchaseOrderNumber_="' . $order->id . '"', $xmlContent);
        $this->assertStringContainsString('PurchaseOrderReference_="ORD-' . $order->id . '"', $xmlContent);
        $this->assertStringContainsString('CustomerOrderReference_="EASY02-' . $order->id . '"', $xmlContent);
        $this->assertStringContainsString('DelPostCodePart1_="SW1A"', $xmlContent);
        $this->assertStringContainsString('DelPostCodePart2_="1AA"', $xmlContent);
        $this->assertStringContainsString('Width_="1200"', $xmlContent);
        $this->assertStringContainsString('Drop_="1500"', $xmlContent);

        Queue::assertPushed(SendOrderXmlToDecora::class, function (SendOrderXmlToDecora $job) use ($order, $expectedPath, $expectedFileName) {
            return $job->orderId === $order->id
                && $job->localPath === $expectedPath
                && $job->remoteFileName === $expectedFileName;
        });

        Mail::assertSent(WelcomeNewUserMail::class);
        Mail::assertSent(DynamicEmail::class, 2);
    }

    public function test_new_guest_checkout_clears_guest_session_cart_rows_and_logs_in_new_user(): void
    {
        Storage::fake('public');
        Mail::fake();
        Queue::fake();

        $sessionId = 'guest-cart-session-xyz';

        Cart::create([
            'user_id' => null,
            'session_id' => $sessionId,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'custom_price' => 120.00,
            'custom_attributes' => ['Width' => 1000, 'Height' => 1000, 'Unit' => 'mm'],
        ]);

        CartSession::create([
            'user_id' => null,
            'session_id' => $sessionId,
            'email' => null,
            'last_activity' => now(),
            'recovered' => false,
        ]);

        $response = $this->post(route('checkout.process'), [
            'first_name' => 'Bob',
            'last_name' => 'Builder',
            'country' => 'GB',
            'address' => '221B Baker Street',
            'city' => 'London',
            'zipcode' => 'M11AE',
            'email' => 'bob.guest@example.com',
            'payment_intent_id' => 'pi_guest_456',
            'session_id' => $sessionId,
        ]);

        $response->assertRedirect(route('checkout.success'));

        $user = User::where('email', 'bob.guest@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Auth::check());
        $this->assertSame($user->id, Auth::id());

        $this->assertDatabaseCount('carts', 0);
        $this->assertDatabaseHas('cart_sessions', [
            'session_id' => $sessionId,
            'recovered' => 1,
        ]);

        $order = Order::first();
        $this->assertSame($user->id, $order->user_id);

        $yearMonth = $order->created_at->format('Y/m');
        $xml = Storage::disk('public')->get("order_xml/{$yearMonth}/EDI-EASY02-{$order->id}.xml");
        $this->assertStringContainsString('DelPostCodePart1_="M1"', $xml);
        $this->assertStringContainsString('DelPostCodePart2_="1AE"', $xml);
    }

    public function test_joining_offer_evaluation_handles_guests_and_returning_customers_without_errors(): void
    {
        Storage::fake('public');
        Mail::fake();
        Queue::fake();

        Offer::create([
            'title' => 'Joining 10% Off',
            'slug' => 'joining-offer',
            'type' => 'joining',
            'value' => 10,
            'applicability' => 'cart',
            'auto_apply' => true,
            'is_active' => true,
        ]);

        Offer::create([
            'title' => 'Spring 5% Off',
            'slug' => 'spring-5',
            'type' => 'percentage',
            'value' => 5,
            'applicability' => 'cart',
            'auto_apply' => true,
            'is_active' => true,
        ]);

        // 1. First-time guest gets the joining offer without crashing on missing isFirstOrder().
        $session1 = 'joining-guest-1';
        Cart::create([
            'user_id' => null,
            'session_id' => $session1,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'custom_price' => 100.00,
            'custom_attributes' => ['Width' => 800, 'Height' => 1000, 'Unit' => 'mm'],
        ]);

        $this->postJson(route('checkout.process'), [
            'first_name' => 'First',
            'last_name' => 'Guest',
            'country' => 'GB',
            'address' => '1 First Road',
            'city' => 'Manchester',
            'zipcode' => 'M1 1AE',
            'email' => 'first.time@example.com',
            'payment_intent_id' => 'pi_joining_1',
            'session_id' => $session1,
        ])->assertOk();

        $firstOrder = Order::latest('id')->first();
        $this->assertEquals(10.00, (float) $firstOrder->offer_discount);

        // Log out and simulate a returning guest (no auth session) using an email tied to a prior customer address.
        Auth::logout();

        $returningAddress = CustomerAddress::create([
            'user_id' => null,
            'first_name' => 'Returning',
            'last_name' => 'Guest',
            'email' => 'returning.guest@example.com',
            'country' => 'GB',
            'address' => '2 Return Road',
            'city' => 'Leeds',
            'zipcode' => 'LS1 1AA',
        ]);
        Order::create([
            'customer_id' => $returningAddress->id,
            'user_id' => null,
            'order_number' => 'ORD-PRIOR-GUEST',
            'subtotal' => 100,
            'vat_percent' => 20,
            'vat_amount' => 20,
            'total' => 100,
            'shipping' => 14,
            'grand_total' => 134,
            'payment_status' => 'paid',
            'payment_method' => 'stripe',
        ]);

        $session2 = 'joining-guest-2';
        Cart::create([
            'user_id' => null,
            'session_id' => $session2,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'custom_price' => 100.00,
            'custom_attributes' => ['Width' => 800, 'Height' => 1000, 'Unit' => 'mm'],
        ]);

        $this->postJson(route('checkout.process'), [
            'first_name' => 'Returning',
            'last_name' => 'Guest',
            'country' => 'GB',
            'address' => '2 Return Road',
            'city' => 'Leeds',
            'zipcode' => 'LS1 1AA',
            'email' => 'returning.guest@example.com',
            'payment_intent_id' => 'pi_joining_2',
            'session_id' => $session2,
        ])->assertOk();

        $returningOrder = Order::latest('id')->first();
        // Joining offer must be excluded; Spring 5% Off applies instead.
        $this->assertEquals(5.00, (float) $returningOrder->offer_discount);
    }

    public function test_optional_email_is_guarded_when_guest_checks_out_without_email(): void
    {
        Storage::fake('public');
        Mail::fake();
        Queue::fake();

        EmailTemplate::create([
            'key' => 'payment_confirmation',
            'subject' => 'Payment #{{order_id}}',
            'body' => 'Body',
            'is_active' => true,
        ]);

        $sessionId = 'no-email-session';
        Cart::create([
            'user_id' => null,
            'session_id' => $sessionId,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'custom_price' => 100.00,
            'custom_attributes' => ['Width' => 800, 'Height' => 1000, 'Unit' => 'mm'],
        ]);

        $this->postJson(route('checkout.process'), [
            'first_name' => 'No',
            'last_name' => 'Email',
            'country' => 'GB',
            'address' => '99 High Street',
            'city' => 'Bristol',
            'zipcode' => 'BS1 4DJ',
            'email' => null,
            'payment_intent_id' => 'pi_no_email',
            'session_id' => $sessionId,
        ])->assertOk();

        $this->assertDatabaseCount('orders', 1);
        Mail::assertNothingSent();
    }

    public function test_database_queue_uploads_xml_to_sftp_and_sftp_outage_does_not_lose_paid_order(): void
    {
        Storage::fake('public');
        Storage::fake('sftp_decora');
        Mail::fake();

        config(['queue.default' => 'database']);

        $sessionId = 'db-queue-session';
        Cart::create([
            'user_id' => null,
            'session_id' => $sessionId,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'custom_price' => 150.00,
            'custom_attributes' => ['Width' => 900, 'Height' => 1200, 'Unit' => 'mm'],
        ]);

        $this->postJson(route('checkout.process'), [
            'first_name' => 'Queue',
            'last_name' => 'Tester',
            'country' => 'GB',
            'address' => '5 Queue Lane',
            'city' => 'York',
            'zipcode' => 'YO1 7DT',
            'email' => 'queue@example.com',
            'payment_intent_id' => 'pi_queue_789',
            'session_id' => $sessionId,
        ])->assertOk();

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertSame(1, DB::table('jobs')->count());

        // Process the queued job from the database queue.
        Artisan::call('queue:work', [
            'connection' => 'database',
            '--once' => true,
        ]);

        $remoteFile = "EDI-EASY02-{$order->id}.xml";
        Storage::disk('sftp_decora')->assertExists($remoteFile);
        $this->assertSame(0, DB::table('jobs')->count());

        // Now verify an SFTP outage during job execution does not roll back a newly persisted order.
        Auth::logout();
        $sessionId2 = 'sftp-outage-session';
        Cart::create([
            'user_id' => null,
            'session_id' => $sessionId2,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'custom_price' => 150.00,
            'custom_attributes' => ['Width' => 900, 'Height' => 1200, 'Unit' => 'mm'],
        ]);

        $this->postJson(route('checkout.process'), [
            'first_name' => 'Outage',
            'last_name' => 'Customer',
            'country' => 'GB',
            'address' => '6 Outage Lane',
            'city' => 'York',
            'zipcode' => 'YO1 7DT',
            'email' => 'outage@example.com',
            'payment_intent_id' => 'pi_outage_999',
            'session_id' => $sessionId2,
        ])->assertOk();

        $outageOrder = Order::latest('id')->first();
        $this->assertNotNull($outageOrder);

        $failingSftp = $this->createMock(Filesystem::class);
        $failingSftp->expects($this->once())
            ->method('put')
            ->willThrowException(new RuntimeException('SFTP server unreachable'));

        Storage::set('sftp_decora', $failingSftp);

        Artisan::call('queue:work', [
            'connection' => 'database',
            '--once' => true,
        ]);

        // Order remains safely persisted even though SFTP upload failed, and job is re-queued for retry.
        $this->assertDatabaseHas('orders', [
            'id' => $outageOrder->id,
            'stripe_payment_id' => 'pi_outage_999',
            'payment_status' => 'paid',
        ]);
        $this->assertSame(1, DB::table('jobs')->where('attempts', 1)->count());
    }

    public function test_checkout_view_handles_json_response_and_post_payment_errors_without_false_payment_failed_alert(): void
    {
        $blade = file_get_contents(resource_path('views/pages/checkout.blade.php'));

        $this->assertNotFalse($blade);
        $this->assertStringContainsString('"Accept": "application/json"', $blade);
        $this->assertStringContainsString("config('services.stripe.key')", $blade);
        $this->assertStringNotContainsString("env('STRIPE_KEY')", $blade);
        $this->assertArrayHasKey('stripe', config('services'));
        $this->assertStringContainsString('processData.redirect_url', $blade);
        $this->assertStringContainsString('Your payment succeeded (reference: ${paymentIntent.id})', $blade);
        $this->assertStringContainsString('Please contact customer support instead of paying again.', $blade);
    }

    public function test_checkout_records_coupon_usage_inside_transaction_for_guest(): void
    {
        Storage::fake('public');
        Mail::fake();
        Queue::fake();

        $coupon = \App\Models\Coupon::create([
            'code' => 'SAVE15',
            'type' => 'fixed',
            'value' => 15.00,
            'used_count' => 0,
            'is_active' => true,
        ]);

        $sessionId = 'coupon-guest-session';
        Cart::create([
            'user_id' => null,
            'session_id' => $sessionId,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'custom_price' => 120.00,
            'custom_attributes' => ['Width' => 1000, 'Height' => 1000, 'Unit' => 'mm'],
        ]);

        $this->withSession([
            'coupon' => ['code' => 'SAVE15', 'discount' => 15.00],
        ])->postJson(route('checkout.process'), [
            'first_name' => 'Coupon',
            'last_name' => 'User',
            'country' => 'GB',
            'address' => '10 Market Street',
            'city' => 'Manchester',
            'zipcode' => 'M1 1AE',
            'email' => 'coupon.user@example.com',
            'payment_intent_id' => 'pi_coupon_123',
            'session_id' => $sessionId,
        ])->assertOk();

        $order = Order::latest('id')->first();
        $user = User::where('email', 'coupon.user@example.com')->first();

        $this->assertDatabaseHas('coupon_usages', [
            'coupon_id' => $coupon->id,
            'user_id' => $user->id,
            'order_id' => $order->id,
        ]);
        $this->assertSame(1, $coupon->fresh()->used_count);
    }
}
