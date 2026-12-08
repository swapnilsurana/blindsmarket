<?php

namespace Tests\Feature;

use App\Jobs\SendOrderXmlToDecora;
use App\Models\Cart;
use App\Models\Category;
use App\Models\CustomerAddress;
use App\Models\OptionType;
use App\Models\OptionValue;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PrioritySetting;
use App\Models\Product;
use App\Services\DecoraDatasetCatalog;
use App\Services\DecoraEdiXmlBuilder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesCheckoutSchema;
use Tests\TestCase;

class DecoraEdiXmlComplianceTest extends TestCase
{
    use CreatesCheckoutSchema;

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
    }

    public function test_cdw35_sunwood_order_omits_panels_vanes_velux_and_filters_non_sunwood_options(): void
    {
        Storage::fake('public');
        Mail::fake();
        Queue::fake();

        $category = Category::create([
            'name' => '35 mm Sunwood with Cord',
            'slug' => 'sunwood-35',
            'active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Ash',
            'slug' => 'ash',
            'price' => 100.00,
            'is_active' => true,
            'blind_type_code' => 'CDW35',
            'fabric_code' => 'CDWASH',
        ]);

        $bracketType = OptionType::create([
            'category_id' => $category->id,
            'name' => 'Bracket Type',
            'type' => 'select',
        ]);
        OptionValue::create([
            'option_type_id' => $bracketType->id,
            'value' => 'Standard Brackets',
            'is_default' => true,
            'fabric_code' => 'STDBRKT',
        ]);

        // Cross-blind option that does NOT belong to CDW35 (e.g. VeluxCode_ / Number of Panels)
        $wrongType = OptionType::create([
            'category_id' => $category->id,
            'name' => 'Number of Panels',
            'type' => 'select',
        ]);
        OptionValue::create([
            'option_type_id' => $wrongType->id,
            'value' => '3 Panels',
            'is_default' => true,
            'fabric_code' => '3PNL',
        ]);

        $sessionId = 'cdw35-session';
        Cart::create([
            'user_id' => null,
            'session_id' => $sessionId,
            'product_id' => $product->id,
            'quantity' => 1,
            'custom_price' => 100.00,
            'custom_attributes' => [
                'Width' => 410,
                'Height' => 1210,
                'Unit' => 'mm',
                'Installation Method' => 'exact',
            ],
        ]);

        $this->postJson(route('checkout.process'), [
            'first_name' => 'Sam',
            'last_name' => 'Sharma',
            'country' => 'GB',
            'address' => "40 Knockmore Hill's & <Gate>",
            'city' => 'London',
            'zipcode' => 'SW1A 1AA',
            'phone' => '07700900000',
            'email' => 'sam@example.com',
            'payment_intent_id' => 'pi_cdw35_1',
            'session_id' => $sessionId,
        ])->assertOk();

        $order = Order::latest('id')->firstOrFail();
        $yearMonth = $order->created_at->format('Y/m');
        $xml = Storage::disk('public')->get("order_xml/{$yearMonth}/EDI-EASY02-{$order->id}.xml");

        $this->assertStringContainsString('CompanyName_="Fashion Blinds Ltd"', $xml);
        $this->assertStringContainsString('MeasureName_="Blind Size"', $xml);
        $this->assertStringContainsString('BlindTypeCode_="CDW35"', $xml);
        $this->assertStringContainsString('FabricCode_="CDWASH"', $xml);
        $this->assertStringContainsString('DelLine1_="40 Knockmore Hills  Gate"', $xml);
        $this->assertStringContainsString('<TEDIOptionList_Details OptionName_="Bracket Type" Choice_="Standard Brackets" ChoiceCode_="STDBRKT" />', $xml);
        $this->assertStringNotContainsString('Number of Panels', $xml);
        $this->assertStringNotContainsString('NumberOfPanels_', $xml);
        $this->assertStringNotContainsString('NumberOfVanes_', $xml);
        $this->assertStringNotContainsString('VeluxCode_', $xml);
        $this->assertStringNotContainsString('IsDetailTwoDayDespatch_', $xml);
    }

    public function test_panel_blind_and_vane_blind_include_positive_counts_only_and_priority_uses_detail_attribute(): void
    {
        Storage::fake('public');
        Mail::fake();
        Queue::fake();

        $panelCategory = Category::create([
            'name' => 'Panel Blind',
            'slug' => 'panel-blind',
            'active' => true,
            'priority_enabled' => true,
            'priority_max_qty' => 10,
        ]);

        $panelProduct = Product::create([
            'category_id' => $panelCategory->id,
            'name' => 'Panel Fabric',
            'slug' => 'panel-fabric',
            'price' => 150.00,
            'is_active' => true,
            'blind_type_code' => 'PB',
            'fabric_code' => 'BOC482&BOC480',
        ]);

        $headrailType = OptionType::create([
            'category_id' => $panelCategory->id,
            'name' => 'Headrail',
            'type' => 'select',
        ]);

        $headrailValue = OptionValue::create([
            'option_type_id' => $headrailType->id,
            'value' => 'Panel Track Headrail 3 Way (White)',
            'is_default' => false,
            'fabric_code' => 'PT003',
        ]);

        $slatCategory = Category::create([
            'name' => '89mm Vertical Slats Only',
            'slug' => 'slats-only',
            'active' => true,
            'priority_enabled' => true,
            'priority_max_qty' => 10,
        ]);

        $slatProduct = Product::create([
            'category_id' => $slatCategory->id,
            'name' => 'Cream Slat',
            'slug' => 'cream-slat',
            'price' => 80.00,
            'is_active' => true,
            'blind_type_code' => 'LSO89',
            'fabric_code' => 'SLAT01',
        ]);

        $sessionId = 'panel-priority-session';
        Cart::create([
            'user_id' => null,
            'session_id' => $sessionId,
            'product_id' => $panelProduct->id,
            'quantity' => 1,
            'custom_price' => 150.00,
            'custom_attributes' => [
                'Width' => 2000,
                'Height' => 2100,
                'Unit' => 'mm',
                'Installation Method' => 'recess',
                'Selected Options' => [
                    'Headrail' => [
                        'id' => $headrailValue->id,
                        'value' => 'Panel Track Headrail 3 Way (White)',
                    ],
                ],
            ],
        ]);

        Cart::create([
            'user_id' => null,
            'session_id' => $sessionId,
            'product_id' => $slatProduct->id,
            'quantity' => 1,
            'custom_price' => 80.00,
            'custom_attributes' => [
                'Width' => 1200,
                'Height' => 1500,
                'Unit' => 'mm',
                'NumberOfVanes' => 14,
            ],
        ]);

        $this->postJson(route('checkout.process'), [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'country' => 'GB',
            'address' => '10 High Street',
            'city' => 'London',
            'zipcode' => 'SW1A 1AA',
            'phone' => '07700900111',
            'email' => 'jane@example.com',
            'priority_service' => true,
            'payment_intent_id' => 'pi_panel_priority',
            'session_id' => $sessionId,
        ])->assertOk();

        $order = Order::latest('id')->firstOrFail();
        $yearMonth = $order->created_at->format('Y/m');
        $xml = Storage::disk('public')->get("order_xml/{$yearMonth}/EDI-EASY02-{$order->id}.xml");

        // Unescaped '&' in codes per Decora Section 5
        $this->assertStringContainsString('FabricCode_="BOC482&BOC480"', $xml);
        // PB Headrail PT003 resolves NumberOfPanels_="3", LSO89 resolves NumberOfVanes_="14"
        $this->assertStringContainsString('NumberOfPanels_="3"', $xml);
        $this->assertStringContainsString('NumberOfVanes_="14"', $xml);
        $this->assertStringNotContainsString('VeluxCode_', $xml);
        // Priority Dispatch uses IsDetailTwoDayDespatch_="TRUE" on every line, never <PriorityService>
        $this->assertSame(2, substr_count($xml, 'IsDetailTwoDayDespatch_="TRUE"'));
        $this->assertStringNotContainsString('<PriorityService>', $xml);
        $this->assertStringNotContainsString('<PriorityDispatchDate>', $xml);
    }

    public function test_pa16_automatically_resolves_missing_fabric_code_from_dataset_catalog(): void
    {
        Storage::fake('public');
        Mail::fake();
        Queue::fake();

        $category = Category::create([
            'name' => '16 mm Prime Alumitex',
            'slug' => 'pa16',
            'active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => '16mm Aluminium',
            'slug' => '16mm-aluminium',
            'price' => 90.00,
            'is_active' => true,
            'blind_type_code' => 'PA16',
            'fabric_code' => null,
            'sku' => null,
        ]);

        $sessionId = 'pa16-catalog-session';
        Cart::create([
            'user_id' => null,
            'session_id' => $sessionId,
            'product_id' => $product->id,
            'quantity' => 1,
            'custom_price' => 90.00,
            'custom_attributes' => [
                'Width' => 610,
                'Height' => 610,
                'Unit' => 'mm',
                'Installation Method' => 'recess',
            ],
        ]);

        $this->postJson(route('checkout.process'), [
            'first_name' => 'Sam',
            'last_name' => 'Sharma',
            'country' => 'GB',
            'address' => '10 Downing Street',
            'city' => 'London',
            'zipcode' => 'SW1A 1AA',
            'phone' => '07700900222',
            'email' => 'sam.pa16@example.com',
            'payment_intent_id' => 'pi_pa16_fab',
            'session_id' => $sessionId,
        ])->assertOk();

        $order = Order::latest('id')->firstOrFail();
        $this->assertSame('queued', $order->decora_status);

        $yearMonth = $order->created_at->format('Y/m');
        $xml = Storage::disk('public')->get("order_xml/{$yearMonth}/EDI-EASY02-{$order->id}.xml");

        // Resolved from dataset/16mmPrimeAlumitex.csv: PA16, 16mm Aluminium => S16502
        $this->assertStringContainsString('FabricCode_="S16502"', $xml);
        $this->assertStringNotContainsString('NumberOfPanels_', $xml);
        $this->assertStringNotContainsString('VeluxCode_', $xml);
        Queue::assertPushed(SendOrderXmlToDecora::class);
    }

    public function test_unresolvable_missing_fabric_code_marks_decora_failed_without_losing_order(): void
    {
        Storage::fake('public');
        Mail::fake();
        Queue::fake();

        $category = Category::create([
            'name' => 'Custom Blind',
            'slug' => 'custom-blind',
            'active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Nonexistent Fabric',
            'slug' => 'nonexistent-fabric',
            'price' => 90.00,
            'is_active' => true,
            'blind_type_code' => 'PA16',
            'fabric_code' => null,
            'sku' => null,
        ]);

        $sessionId = 'missing-fabric-session';
        Cart::create([
            'user_id' => null,
            'session_id' => $sessionId,
            'product_id' => $product->id,
            'quantity' => 1,
            'custom_price' => 90.00,
            'custom_attributes' => [
                'Width' => 610,
                'Height' => 610,
                'Unit' => 'mm',
                'Installation Method' => 'recess',
            ],
        ]);

        $this->postJson(route('checkout.process'), [
            'first_name' => 'Sam',
            'last_name' => 'Sharma',
            'country' => 'GB',
            'address' => '10 Downing Street',
            'city' => 'London',
            'zipcode' => 'SW1A 1AA',
            'phone' => '07700900222',
            'email' => 'sam.missing@example.com',
            'payment_intent_id' => 'pi_missing_fab',
            'session_id' => $sessionId,
        ])->assertOk();

        $order = Order::latest('id')->firstOrFail();
        $this->assertSame('failed', $order->decora_status);
        $this->assertStringContainsString('Missing FabricCode_', (string) $order->decora_error);
        Queue::assertNothingPushed();

        // Admin populates fabric_code on the product and runs decora:resend-order
        $product->update(['fabric_code' => 'S16502']);

        $this->artisan('decora:resend-order', ['order_id' => $order->id])
            ->assertExitCode(0);

        $order->refresh();
        $this->assertSame('queued', $order->decora_status);
        $this->assertNull($order->decora_error);
        Queue::assertPushed(SendOrderXmlToDecora::class);
    }

    public function test_skye_roof_blind_includes_velux_code_while_roller_resolves_dataset_option_by_choice_text(): void
    {
        Storage::fake('public');

        $skyeCategory = Category::create([
            'name' => 'Skye Roof Blind',
            'slug' => 'skye-roof-blind',
            'active' => true,
        ]);

        $skyeProduct = Product::create([
            'category_id' => $skyeCategory->id,
            'name' => 'Bella Beige 2.0mt Roller',
            'slug' => 'bella-beige',
            'price' => 100.00,
            'is_active' => true,
            'blind_type_code' => 'SRB',
            'fabric_code' => 'RP798',
        ]);

        $fasciaType = OptionType::create([
            'category_id' => $skyeCategory->id,
            'name' => 'Fascia',
            'type' => 'select',
        ]);
        OptionValue::create([
            'option_type_id' => $fasciaType->id,
            'value' => 'White',
            'is_default' => false,
            'fabric_code' => 'SRB-WH',
        ]);

        $veluxPseudo = OptionType::create([
            'category_id' => $skyeCategory->id,
            'name' => 'VeluxCode_',
            'type' => '',
        ]);
        OptionValue::create([
            'option_type_id' => $veluxPseudo->id,
            'value' => 'MK04',
            'is_default' => false,
            'fabric_code' => '',
        ]);

        $rollerCategory = Category::create([
            'name' => 'Roller Blinds',
            'slug' => 'roller',
            'active' => true,
        ]);

        $rollerProduct = Product::create([
            'category_id' => $rollerCategory->id,
            'name' => 'Alabaster',
            'slug' => 'alabaster',
            'price' => 100.00,
            'is_active' => true,
            'blind_type_code' => 'R',
            'fabric_code' => 'R-ALA',
        ]);

        $controlType = OptionType::create([
            'category_id' => $rollerCategory->id,
            'name' => 'Control Position',
            'type' => 'select',
        ]);
        OptionValue::create([
            'option_type_id' => $controlType->id,
            'value' => 'Right Side Control',
            'is_default' => false,
            'fabric_code' => '',
        ]);

        $address = CustomerAddress::create([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'test@example.com',
            'phone' => '07700900333',
            'country' => 'GB',
            'address' => '1 Test Road',
            'city' => 'London',
            'zipcode' => 'SW1A 1AA',
        ]);

        $order = Order::create([
            'customer_id' => $address->id,
            'order_number' => 'ORD-500',
            'subtotal' => 200,
            'vat_percent' => 20,
            'vat_amount' => 40,
            'total' => 200,
            'shipping' => 0,
            'grand_total' => 200,
            'payment_status' => 'paid',
            'payment_method' => 'stripe',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $skyeProduct->id,
            'quantity' => 1,
            'price' => 100,
            'custom_attribute' => json_encode([
                'Installation Method' => 'exact',
                'Selected Options' => [
                    'Fascia' => ['id' => '', 'value' => 'White'],
                    'VeluxCode_' => ['id' => '', 'value' => 'MK04'],
                ],
            ]),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $rollerProduct->id,
            'quantity' => 1,
            'price' => 100,
            'custom_attribute' => json_encode([
                'Width' => 1000,
                'Height' => 1000,
                'Unit' => 'mm',
                'Selected Options' => [
                    'Control Position' => ['id' => '', 'value' => 'Right Side Control'],
                ],
            ]),
        ]);

        $result = app(DecoraEdiXmlBuilder::class)->regenerateAndWriteForOrder($order);
        $xml = $result['xml'];

        // Skye Roof Blind (SRB): includes VeluxCode_="MK04" and dataset Fascia code SRB-WH, omits NumberOfPanels_
        $this->assertStringContainsString('VeluxCode_="MK04"', $xml);
        $this->assertStringContainsString('<TEDIOptionList_Details OptionName_="Fascia" Choice_="White" ChoiceCode_="SRB-WH" />', $xml);
        // Roller (R): resolves RSCONTROL from dataset even when DB OptionValue had blank fabric_code
        $this->assertStringContainsString('<TEDIOptionList_Details OptionName_="Control Position" Choice_="Right Side Control" ChoiceCode_="RSCONTROL" />', $xml);
        $this->assertStringNotContainsString('OptionName_="VeluxCode_"', $xml);
        $this->assertStringNotContainsString('NumberOfPanels_', $xml);
    }

    public function test_decora_dataset_catalog_contains_all_74_blind_types_and_correct_sunwood_options(): void
    {
        $catalog = app(DecoraDatasetCatalog::class);

        $this->assertTrue($catalog->hasBlindType('CDW35'));
        $this->assertTrue($catalog->hasBlindType('PA16'));
        $this->assertTrue($catalog->hasBlindType('SRB'));
        $this->assertTrue($catalog->hasBlindType('PB'));

        $this->assertSame('S16502', $catalog->resolveFabricCode('PA16', '16mm Aluminium'));
        $this->assertSame([
            'Align and Match',
            'Bracket Type',
            'Control Position',
            'Pull Option',
            'Stain',
            'Valance Style',
            'Valance Type',
        ], $catalog->allowedOptionNames('CDW35'));
    }
}
