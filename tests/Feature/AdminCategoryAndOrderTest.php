<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Jobs\SendOrderXmlToDecora;
use App\Models\Category;
use App\Models\CustomerAddress;
use App\Models\OptionType;
use App\Models\OptionValue;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PriceTable;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\Concerns\CreatesCheckoutSchema;
use Tests\TestCase;

class AdminCategoryAndOrderTest extends TestCase
{
    use CreatesCheckoutSchema;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCheckoutSchema();

        DB::table('site_settings')->insert([
            'contact_email' => 'support@example.com',
            'contact_phone' => '02070000000',
            'copyright_text' => 'Blinds Market',
        ]);
        cache()->forget('site_settings');

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
            'role' => 'admin',
        ]);
    }

    public function test_roller_and_skyroof_category_edit_pages_load_with_large_datasets_and_save_markup(): void
    {
        // Create Skyroof (ID 49) with kit-based null width/drop price rows and many Velux option values
        $skyroof = new Category([
            'name' => 'Skyroof Blinds',
            'slug' => 'skyroof-blinds',
            'status' => true,
            'markup_type' => 'percent',
            'markup_value' => 0,
        ]);
        $skyroof->id = 49;
        $skyroof->save();

        // Create Roller sub-category (ID 52) with 300+ price table rows and option values
        $roller = new Category([
            'name' => 'Roller Subcategory',
            'slug' => 'roller-sub',
            'status' => true,
            'markup_type' => 'percent',
            'markup_value' => 0,
        ]);
        $roller->id = 52;
        $roller->save();

        $priceRows = [];
        for ($w = 600; $w <= 2400; $w += 100) {
            for ($d = 600; $d <= 2200; $d += 100) {
                $priceRows[] = [
                    'category_id' => $roller->id,
                    'price_group' => 'A',
                    'width' => $w,
                    'drop' => $d,
                    'price' => 45.00,
                    'unit' => 'mm',
                    'is_active' => 1,
                ];
            }
        }
        DB::table('price_tables')->insert($priceRows);

        DB::table('price_tables')->insert([
            [
                'category_id' => $skyroof->id,
                'price_group' => 'A',
                'width' => null,
                'drop' => null,
                'price' => 80.00,
                'system_type' => 'VELUX',
                'code' => 'MK04',
                'is_active' => 1,
            ],
            [
                'category_id' => $skyroof->id,
                'price_group' => 'A',
                'width' => null,
                'drop' => null,
                'price' => 92.00,
                'system_type' => 'VELUX',
                'code' => 'PK08',
                'is_active' => 1,
            ],
        ]);

        $veluxType = OptionType::create([
            'category_id' => $skyroof->id,
            'name' => 'VeluxCode_',
            'type' => '',
            'show_on_product_detail' => true,
        ]);

        $optionValues = [];
        for ($i = 1; $i <= 150; $i++) {
            $optionValues[] = [
                'option_type_id' => $veluxType->id,
                'value' => "CODE-{$i}",
                'is_default' => $i === 1 ? 1 : 0,
                'show_in_options' => 1,
            ];
        }
        DB::table('option_values')->insert($optionValues);

        $this->actingAs($this->admin);

        // Verify both Category ID 49 and Category ID 52 edit pages load cleanly (200 OK)
        $this->get('/admin/categories/49/edit')
            ->assertOk()
            ->assertSee('Skyroof Blinds')
            ->assertSee('MK04');

        $this->get('/admin/categories/52/edit')
            ->assertOk()
            ->assertSee('Roller Subcategory')
            ->assertSee('Price Tables');

        // Verify admin can update and save markup on Roller (ID 52) via Livewire
        Livewire::test(EditCategory::class, ['record' => $roller->getKey()])
            ->fillForm([
                'markup_type' => 'percent',
                'markup_value' => 35,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEquals(35.0, (float) $roller->fresh()->markup_value);
        $this->assertSame('percent', $roller->fresh()->markup_type);
    }

    public function test_admin_order_view_and_edit_display_customer_blinds_options_location_and_decora_status(): void
    {
        Storage::fake('public');
        Storage::fake('sftp_decora');

        $category = Category::create([
            'name' => 'Roller Blinds',
            'slug' => 'roller-blinds',
            'status' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Midnight Blackout',
            'slug' => 'midnight-blackout',
            'price' => 120.00,
            'blind_type_code' => 'ROL',
            'fabric_code' => 'BLK-99',
            'sku' => 'SKU-BLK-99',
            'is_active' => true,
        ]);

        $address = CustomerAddress::create([
            'first_name' => 'Oliver',
            'last_name' => 'Bennett',
            'email' => 'oliver@example.com',
            'phone' => '07700900123',
            'country' => 'GB',
            'address' => '42 High Street',
            'apartment' => 'Flat 3B',
            'city' => 'Manchester',
            'state' => 'Greater Manchester',
            'zipcode' => 'M1 1AE',
        ]);

        $order = Order::create([
            'customer_id' => $address->id,
            'order_number' => 'ORD-101',
            'subtotal' => 240.00,
            'vat_percent' => 20,
            'vat_amount' => 42.33,
            'total' => 240.00,
            'shipping' => 14.00,
            'grand_total' => 254.00,
            'payment_status' => 'paid',
            'payment_method' => 'stripe',
            'stripe_payment_id' => 'pi_admin_view_101',
            'decora_status' => 'queued',
            'decora_xml_file' => 'EDI-EASY02-1.xml',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 120.00,
            'custom_attribute' => json_encode([
                'Width' => '1200',
                'Height' => '1500',
                'Unit' => 'mm',
                'Installation Method' => 'recess',
                'Location' => 'Master Bedroom',
                'Selected Options' => [
                    'Control Side' => ['id' => 1, 'value' => 'Right Hand'],
                    'Chain Colour' => ['id' => 2, 'value' => 'Chrome'],
                ],
            ]),
        ]);

        $yearMonth = $order->created_at->format('Y/m');
        $localPath = "order_xml/{$yearMonth}/EDI-EASY02-{$order->id}.xml";
        $remoteFile = "EDI-EASY02-{$order->id}.xml";
        Storage::disk('public')->put($localPath, '<Transfer><Test /></Transfer>');

        // Run SFTP job and verify Order decora_status updates to sent
        (new SendOrderXmlToDecora($order->id, $localPath, $remoteFile))->handle();

        $order->refresh();
        $this->assertSame('sent', $order->decora_status);
        $this->assertNotNull($order->decora_sent_at);
        $this->assertNull($order->decora_error);

        $this->actingAs($this->admin);

        // View Order page shows customer, address, blinds, dimensions, location, options, and Decora status
        $this->get('/admin/orders')
            ->assertOk()
            ->assertSee('Refresh');

        Livewire::test(\App\Filament\Resources\Orders\Pages\ListOrders::class)
            ->callAction('refresh')
            ->assertHasNoErrors();

        $this->get("/admin/orders/{$order->id}")
            ->assertOk()
            ->assertSee('Oliver Bennett')
            ->assertSee('oliver@example.com')
            ->assertSee('07700900123')
            ->assertSee('42 High Street')
            ->assertSee('M1 1AE')
            ->assertSee('Midnight Blackout')
            ->assertSee('Roller Blinds')
            ->assertSee('BLK-99')
            ->assertSee('1200')
            ->assertSee('1500')
            ->assertSee('Master Bedroom')
            ->assertSee('Right Hand')
            ->assertSee('Chrome')
            ->assertSee('Sent to Decora')
            ->assertSee("EDI-EASY02-{$order->id}.xml");

        // Edit Order page also renders cleanly with all details
        $this->get("/admin/orders/{$order->id}/edit")
            ->assertOk()
            ->assertSee('Oliver Bennett')
            ->assertSee('Midnight Blackout')
            ->assertSee('Master Bedroom')
            ->assertSee('Sent to Decora');

        // Verify failure updates decora_status and decora_error
        $failingSftp = $this->createMock(Filesystem::class);
        $failingSftp->method('put')->willThrowException(new RuntimeException('SFTP auth failed'));
        Storage::set('sftp_decora', $failingSftp);

        $job = new SendOrderXmlToDecora($order->id, $localPath, $remoteFile);
        $job->failed(new RuntimeException('SFTP auth failed'));

        $order->refresh();
        $this->assertSame('failed', $order->decora_status);
        $this->assertSame('SFTP auth failed', $order->decora_error);
    }
}
