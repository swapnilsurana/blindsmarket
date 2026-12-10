<?php

namespace Tests\Feature;

use App\Mail\CouponNotificationMail;
use App\Mail\DynamicEmail;
use App\Mail\NewOfferCreatedMail;
use App\Mail\WelcomeNewUserMail;
use App\Models\Cart;
use App\Models\CartSession;
use App\Models\Category;
use App\Models\EmailTemplate;
use App\Models\Order;
use App\Models\PrioritySetting;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreatesCheckoutSchema;
use Tests\TestCase;

class EmailSetupAndCheckoutMailTest extends TestCase
{
    use CreatesCheckoutSchema;

    private Category $category;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCheckoutSchema();

        config(['mail.default' => 'array']);

        PrioritySetting::create([
            'enabled' => false,
            'fee' => 19.95,
            'cutoff_time' => '11:00:00',
            'countdown_enabled' => false,
            'supplier_priority_enabled' => false,
        ]);

        $this->category = Category::create([
            'name' => 'Roller Blinds',
            'slug' => 'roller-blinds',
            'active' => true,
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
    }

    public function test_dynamic_email_preserves_custom_subject_and_html_through_array_transport(): void
    {
        $sent = Mail::mailer('array')->getSymfonyTransport();
        $sent->flush();

        Mail::mailer('array')->to('customer@example.com')->send(
            new DynamicEmail('Your order #42 has been confirmed', '<p>Hello Jane</p>')
        );

        $messages = $sent->messages();
        $this->assertCount(1, $messages);

        $rawMessage = $messages->first()->getOriginalMessage();
        $this->assertSame('Your order #42 has been confirmed', $rawMessage->getSubject());
        $this->assertStringContainsString('<p>Hello Jane</p>', (string) $rawMessage->getHtmlBody());
    }

    public function test_checkout_sends_real_subject_and_body_and_falls_back_when_templates_missing(): void
    {
        Storage::fake('public');
        $transport = Mail::mailer('array')->getSymfonyTransport();
        $transport->flush();

        $sessionId = 'fallback-email-session';
        Cart::create([
            'user_id' => null,
            'session_id' => $sessionId,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'custom_price' => 100.00,
            'custom_attributes' => ['Width' => 900, 'Height' => 1200, 'Unit' => 'mm'],
        ]);

        $this->postJson(route('checkout.process'), [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'country' => 'GB',
            'address' => '10 Downing Street',
            'city' => 'London',
            'zipcode' => 'SW1A 1AA',
            'email' => 'jane@example.com',
            'payment_intent_id' => 'pi_fallback_1',
            'session_id' => $sessionId,
        ])->assertOk();

        $messages = $transport->messages();
        // WelcomeNewUserMail + fallback payment_confirmation + fallback order_confirmation
        $this->assertCount(3, $messages);

        $subjects = array_map(
            fn ($item): string => (string) $item->getOriginalMessage()->getSubject(),
            $messages->all()
        );

        $this->assertContains('Payment Receipt for ORD-1 (£114.00) | Blinds Market', $subjects);
        $this->assertContains('Order Confirmed: ORD-1 | Blinds Market', $subjects);
        $this->assertNotContains('Dynamic Email', $subjects);

        $bodies = array_map(
            fn ($item): string => (string) $item->getOriginalMessage()->getHtmlBody(),
            $messages->all()
        );
        $orderEmailBody = implode("\n", $bodies);
        $this->assertStringContainsString('ORD-1', $orderEmailBody);
        $this->assertStringContainsString('Alabaster White', $orderEmailBody);
        $this->assertStringContainsString('10 Downing Street', $orderEmailBody);
        $this->assertStringContainsString('/track/order/1', $orderEmailBody);
    }

    public function test_logged_in_user_receives_confirmation_emails_even_if_email_field_is_empty(): void
    {
        Storage::fake('public');
        $transport = Mail::mailer('array')->getSymfonyTransport();
        $transport->flush();

        EmailTemplate::create([
            'key' => 'payment_confirmation',
            'subject' => 'Payment received for order #{{order_id}}',
            'body' => '<p>Paid #{{order_id}} by {{customer_name}}</p>',
            'is_active' => true,
        ]);
        EmailTemplate::create([
            'key' => 'order_confirmation',
            'subject' => 'Your order #{{order_id}} has been confirmed',
            'body' => '<p>Confirmed #{{order_id}} for {{customer_name}}</p>',
            'is_active' => true,
        ]);

        $user = User::create([
            'name' => 'Logged In User',
            'email' => 'loggedin@example.com',
            'password' => bcrypt('secret123'),
        ]);

        Cart::create([
            'user_id' => $user->id,
            'session_id' => 'auth-session',
            'product_id' => $this->product->id,
            'quantity' => 1,
            'custom_price' => 100.00,
            'custom_attributes' => ['Width' => 900, 'Height' => 1200, 'Unit' => 'mm'],
        ]);

        $this->actingAs($user)->postJson(route('checkout.process'), [
            'first_name' => 'Logged',
            'last_name' => 'User',
            'country' => 'GB',
            'address' => '10 Downing Street',
            'city' => 'London',
            'zipcode' => 'SW1A 1AA',
            'email' => null,
            'payment_intent_id' => 'pi_auth_1',
        ])->assertOk();

        $messages = $transport->messages();
        $this->assertCount(2, $messages);

        $subjects = array_map(
            fn ($item): string => (string) $item->getOriginalMessage()->getSubject(),
            $messages->all()
        );
        $this->assertSame([
            'Payment received for order #1',
            'Your order #1 has been confirmed',
        ], $subjects);
    }

    public function test_checkout_view_prefills_authenticated_user_email_and_requires_email(): void
    {
        $blade = file_get_contents(resource_path('views/pages/checkout.blade.php'));
        $this->assertNotFalse($blade);
        $this->assertStringContainsString('type="email"', $blade);
        $this->assertStringContainsString("auth()->user()->email ?? ''", $blade);
    }

    public function test_registration_and_all_mailables_render_when_site_settings_and_joining_offer_are_absent(): void
    {
        cache()->forget('site_settings');
        $transport = Mail::mailer('array')->getSymfonyTransport();
        $transport->flush();

        $this->post('/register', [
            'name' => 'New Customer',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('home'));

        $this->assertCount(1, $transport->messages());

        $dummyOffer = (object) [
            'title' => 'Spring Offer',
            'description' => '10% off',
            'value' => 10,
            'type' => 'percentage',
            'ends_at' => now()->addDays(5),
            'slug' => 'spring-offer',
        ];
        $this->assertStringContainsString('Spring Offer', (new NewOfferCreatedMail($dummyOffer))->render());

        $dummyCoupon = (object) [
            'title' => 'Coupon Title',
            'description' => 'Save £10',
            'code' => 'SAVE10',
            'ends_at' => now()->addDays(5)->toDateString(),
        ];
        $this->assertStringContainsString('SAVE10', (new CouponNotificationMail($dummyCoupon))->render());
    }

    public function test_abandoned_cart_command_sends_active_template_and_marks_sent(): void
    {
        $transport = Mail::mailer('array')->getSymfonyTransport();
        $transport->flush();

        EmailTemplate::create([
            'key' => 'cart_abandonment',
            'subject' => 'You left items in your cart',
            'body' => '<p>Hello {{customer_name}}, <a href="{{cart_link}}">Return</a></p>',
            'is_active' => true,
        ]);

        Cart::create([
            'user_id' => null,
            'session_id' => 'abandoned-sess-1',
            'product_id' => $this->product->id,
            'quantity' => 1,
            'custom_price' => 100.00,
        ]);

        $session = CartSession::create([
            'user_id' => null,
            'session_id' => 'abandoned-sess-1',
            'email' => 'abandon@example.com',
            'last_activity' => now()->subHours(2),
            'abandoned_mail_sent' => false,
            'recovered' => false,
        ]);

        Artisan::call('cart:mail');

        $this->assertCount(1, $transport->messages());
        $this->assertTrue((bool) $session->fresh()->abandoned_mail_sent);
    }

    public function test_seeded_checkout_emails_include_detailed_order_summary_and_working_tracking_links(): void
    {
        Storage::fake('public');
        $this->setUpLayoutSchema();
        $this->seed(EmailTemplateSeeder::class);

        $transport = Mail::mailer('array')->getSymfonyTransport();
        $transport->flush();

        $sessionId = 'seeded-rich-email-session';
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
                'Selected Options' => [
                    'Control Side' => ['value' => 'Right'],
                ],
            ],
        ]);

        $this->postJson(route('checkout.process'), [
            'first_name' => 'Sam',
            'last_name' => 'Sharma',
            'country' => 'GB',
            'address' => '221B Baker Street',
            'city' => 'London',
            'zipcode' => 'NW1 6XE',
            'email' => 'sam@example.com',
            'payment_intent_id' => 'pi_rich_120',
            'session_id' => $sessionId,
        ])->assertOk();

        $order = Order::firstOrFail();
        $messages = $transport->messages();
        $this->assertCount(3, $messages);

        $paymentMessage = $messages[1]->getOriginalMessage();
        $orderMessage = $messages[2]->getOriginalMessage();

        $this->assertStringContainsString($order->order_number, (string) $paymentMessage->getSubject());
        $this->assertStringContainsString($order->order_number, (string) $orderMessage->getSubject());

        foreach ([(string) $paymentMessage->getHtmlBody(), (string) $orderMessage->getHtmlBody()] as $body) {
            $this->assertStringContainsString($order->order_number, $body);
            $this->assertStringContainsString('Alabaster White', $body);
            $this->assertStringContainsString('Width: 120', $body);
            $this->assertStringContainsString('Control Side: Right', $body);
            $this->assertStringContainsString('221B Baker Street', $body);
            $this->assertStringContainsString('/track/order/' . $order->id, $body);
            $this->assertStringContainsString('/account/orders/' . $order->id, $body);
        }

        // Signed tracking URL works directly without requiring login; unsigned is rejected.
        $signedUrl = URL::signedRoute('track.order', ['order' => $order->id]);
        $this->get($signedUrl)
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Alabaster White')
            ->assertSee('221B Baker Street');

        $this->get(route('track.order', ['order' => $order->id]))->assertStatus(403);

        // Manual /track lookup succeeds with matching order number + email and rejects wrong email.
        $this->post(route('track'), [
            'order_number' => $order->order_number,
            'email' => 'sam@example.com',
        ])->assertOk()->assertSee($order->order_number)->assertSee('Alabaster White');

        $this->post(route('track'), [
            'order_number' => $order->order_number,
            'email' => 'wrong@example.com',
        ])->assertOk()->assertSee('We could not find an order matching');
    }

    public function test_upgrade_migration_replaces_legacy_vague_templates_and_keeps_custom_ones(): void
    {
        EmailTemplate::create([
            'key' => 'order_confirmation',
            'name' => 'Order Confirmation',
            'subject' => 'Your order #{{order_id}} has been confirmed',
            'body' => '<p>Your order #{{order_id}} has been successfully placed.</p>',
            'is_active' => true,
        ]);

        EmailTemplate::create([
            'key' => 'payment_confirmation',
            'name' => 'Payment Confirmation',
            'subject' => 'Custom Payment {{order_number}}',
            'body' => '<p>Custom body {{order_summary}} <a href="{{track_url}}">Track</a></p>',
            'is_active' => true,
        ]);

        $migration = require database_path('migrations/2026_12_10_000001_upgrade_default_email_templates.php');
        $migration->up();

        $upgradedOrder = EmailTemplate::where('key', 'order_confirmation')->firstOrFail();
        $this->assertStringContainsString('{{order_summary}}', $upgradedOrder->body);
        $this->assertStringContainsString('{{track_url}}', $upgradedOrder->body);

        $customPayment = EmailTemplate::where('key', 'payment_confirmation')->firstOrFail();
        $this->assertSame('Custom Payment {{order_number}}', $customPayment->subject);
    }

    public function test_mail_check_command_verifies_templates_and_mailables(): void
    {
        foreach ([
            'order_confirmation',
            'payment_confirmation',
            'cart_abandonment',
            'checkout_reminder',
            'fraud_verification',
            'order_cancellation',
        ] as $key) {
            EmailTemplate::create([
                'key' => $key,
                'subject' => "Subject {$key}",
                'body' => "<p>Body {$key}</p>",
                'is_active' => true,
            ]);
        }

        $this->artisan('mail:check', ['--skip-network' => true])
            ->expectsOutputToContain('OK DynamicEmail')
            ->expectsOutputToContain('OK WelcomeNewUserMail')
            ->expectsOutputToContain('OK NewOfferCreatedMail')
            ->expectsOutputToContain('OK CouponNotificationMail')
            ->assertExitCode(0);
    }

    public function test_resend_transport_instantiates_and_mail_check_validates_resend_config(): void
    {
        foreach ([
            'order_confirmation',
            'payment_confirmation',
            'cart_abandonment',
            'checkout_reminder',
            'fraud_verification',
            'order_cancellation',
        ] as $key) {
            EmailTemplate::create([
                'key' => $key,
                'subject' => "Subject {$key}",
                'body' => "<p>Body {$key}</p>",
                'is_active' => true,
            ]);
        }

        config([
            'mail.default' => 'resend',
            'services.resend.key' => '',
        ]);

        $this->artisan('mail:check', ['--skip-network' => true])
            ->expectsOutputToContain('RESEND_KEY (or RESEND_API_KEY) is not configured.')
            ->assertExitCode(1);

        config(['services.resend.key' => 're_test_dummy_key']);
        Mail::purge('resend');

        $transport = Mail::mailer('resend')->getSymfonyTransport();
        $this->assertInstanceOf(\Illuminate\Mail\Transport\ResendTransport::class, $transport);

        $this->artisan('mail:check', ['--skip-network' => true])
            ->expectsOutputToContain('Resend SDK:       installed')
            ->expectsOutputToContain('Resend transport: OK')
            ->assertExitCode(0);
    }
}
