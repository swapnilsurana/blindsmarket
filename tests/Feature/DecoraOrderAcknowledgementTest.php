<?php

namespace Tests\Feature;

use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\CustomerAddress;
use App\Models\DecoraOrderAcknowledgement;
use App\Models\Order;
use App\Models\User;
use App\Services\DecoraOrderAcknowledgementService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\CreatesCheckoutSchema;
use Tests\TestCase;

class DecoraOrderAcknowledgementTest extends TestCase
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
            'role' => 'admin',
            'is_admin' => true,
        ]);
    }

    public function test_sync_downloads_parses_and_matches_order_acknowledgement_idempotently(): void
    {
        Storage::fake('public');
        Storage::fake('sftp_decora_acknowledgements');

        $address = $this->createAddress();
        $order = Order::create([
            'customer_id' => $address->id,
            'order_number' => 'ORD-501',
            'subtotal' => 100.00,
            'vat_percent' => 20,
            'vat_amount' => 16.67,
            'total' => 100.00,
            'shipping' => 0,
            'grand_total' => 100.00,
            'payment_status' => 'paid',
            'decora_status' => 'sent',
            'decora_xml_file' => 'EDI-EASY02-1.xml',
            'decora_sent_at' => now()->subMinutes(10),
        ]);

        $ackXml = <<<XML
<?xml version="1.0" encoding="utf-8"?>
<TransferXMLDocument>
  <OrderAcknowledgement OrderNo="788888" OrderDate="10/10/2025" CustomerOrderNo="{$order->id}" CustomerReference="ORD-501" RequiredDate="20/11/2025" OrderContactName="Fashion Blinds Ltd" DeliveryCompanyName="Fashion Blinds Ltd" DeliveryAddress1="42 High Street" DeliveryAddress2="" DeliveryAddress3="Manchester" DeliveryAddress4="Greater Manchester" DeliveryPostCode="M1 1AE" SubAccountCode="">
    <Detail BlindTypeDescription="25mm Alumitex Venetian" FabricDescription="25mm Slat Cool Grey" ControlType="Left" Bracket="25mm Installation Bracket" Quantity="1.00" Width="2040" Drop="1970" UnitPrice="103.55" DiscountPercent="55.00" VAT="9.32" NettPrice="46.60" Total="55.92" />
    <Detail BlindTypeDescription="25mm Alumitex Venetian" FabricDescription="25mm Slat Cool Grey" ControlType="Right" Bracket="25mm Installation Bracket" Quantity="1.00" Width="1010" Drop="1970" UnitPrice="59.06" DiscountPercent="55.00" VAT="5.32" NettPrice="26.58" Total="31.90" />
  </OrderAcknowledgement>
</TransferXMLDocument>
XML;

        Storage::disk('sftp_decora_acknowledgements')->put('788888_ORD-501FashionBlinds.xml', $ackXml);
        Storage::disk('sftp_decora_acknowledgements')->put('ignore-me.txt', 'not xml');

        $this->artisan('decora:fetch-acknowledgements')
            ->assertExitCode(0);

        // Remote file must remain untouched (download-only SFTP folder)
        Storage::disk('sftp_decora_acknowledgements')->assertExists('788888_ORD-501FashionBlinds.xml');

        $ack = DecoraOrderAcknowledgement::firstOrFail();
        $this->assertSame($order->id, $ack->order_id);
        $this->assertSame('788888', $ack->decora_order_no);
        $this->assertSame((string) $order->id, $ack->customer_order_no);
        $this->assertSame('ORD-501', $ack->customer_reference);
        $this->assertSame('2025-10-10', $ack->order_date?->toDateString());
        $this->assertSame('2025-11-20', $ack->required_date?->toDateString());
        $this->assertSame(73.18, (float) $ack->nett_total);
        $this->assertSame(14.64, (float) $ack->vat_total);
        $this->assertSame(87.82, (float) $ack->gross_total);
        $this->assertCount(2, $ack->details);

        Storage::disk('public')->assertExists($ack->local_path);

        $order->refresh();
        $this->assertSame('acknowledged', $order->decora_status);
        $this->assertSame('788888', $order->decora_order_no);
        $this->assertNotNull($order->decora_acknowledged_at);

        // Second sync skips already downloaded file
        $secondSummary = app(DecoraOrderAcknowledgementService::class)->sync();
        $this->assertSame(1, $secondSummary['checked']);
        $this->assertSame(0, $secondSummary['downloaded']);
        $this->assertSame(1, $secondSummary['skipped']);

        // Force re-sync re-downloads without creating duplicate rows
        $forceSummary = app(DecoraOrderAcknowledgementService::class)->sync(force: true);
        $this->assertSame(1, $forceSummary['downloaded']);
        $this->assertSame(1, DecoraOrderAcknowledgement::count());
    }

    public function test_split_orders_aggregate_decora_order_numbers_and_display_in_admin(): void
    {
        Storage::fake('public');
        Storage::fake('sftp_decora_acknowledgements');

        $address = $this->createAddress();
        $order = Order::create([
            'customer_id' => $address->id,
            'order_number' => 'ORD-777',
            'subtotal' => 200.00,
            'vat_percent' => 20,
            'vat_amount' => 33.33,
            'total' => 200.00,
            'shipping' => 0,
            'grand_total' => 200.00,
            'payment_status' => 'paid',
            'decora_status' => 'sent',
            'decora_xml_file' => 'EDI-EASY02-1.xml',
            'decora_sent_at' => now(),
        ]);

        Storage::disk('sftp_decora_acknowledgements')->put(
            '788888_ORD-777.xml',
            "<?xml version=\"1.0\" encoding=\"utf-8\"?><TransferXMLDocument><OrderAcknowledgement OrderNo=\"788888\" OrderDate=\"08/12/2026\" CustomerOrderNo=\"{$order->id}\" CustomerReference=\"ORD-777\" RequiredDate=\"15/12/2026\"><Detail UnitPrice=\"50.00\" VAT=\"10.00\" NettPrice=\"50.00\" Total=\"60.00\" /></OrderAcknowledgement></TransferXMLDocument>"
        );
        Storage::disk('sftp_decora_acknowledgements')->put(
            '788889_ORD-777.xml',
            "<?xml version=\"1.0\" encoding=\"utf-8\"?><TransferXMLDocument><OrderAcknowledgement OrderNo=\"788889\" OrderDate=\"08/12/2026\" CustomerOrderNo=\"{$order->id}\" CustomerReference=\"ORD-777\" RequiredDate=\"18/12/2026\"><Detail UnitPrice=\"80.00\" VAT=\"16.00\" NettPrice=\"80.00\" Total=\"96.00\" /></OrderAcknowledgement></TransferXMLDocument>"
        );

        $this->actingAs($this->admin);

        Livewire::test(ListOrders::class)
            ->callAction('fetchDecoraAcknowledgements')
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertSame('acknowledged', $order->decora_status);
        $this->assertSame('788888, 788889', $order->decora_order_no);
        $this->assertCount(2, $order->decoraAcknowledgements);

        $this->get("/admin/orders/{$order->id}")
            ->assertOk()
            ->assertSee('Acknowledged by Decora')
            ->assertSee('788888, 788889')
            ->assertSee('788888_ORD-777.xml')
            ->assertSee('788889_ORD-777.xml');

        $this->get("/admin/orders/{$order->id}/edit")
            ->assertOk()
            ->assertSee('Acknowledged by Decora')
            ->assertSee('788888, 788889');
    }

    public function test_invalid_xml_reports_error_without_blocking_valid_acknowledgements(): void
    {
        Storage::fake('public');
        Storage::fake('sftp_decora_acknowledgements');

        $address = $this->createAddress();
        $order = Order::create([
            'customer_id' => $address->id,
            'order_number' => 'ORD-888',
            'subtotal' => 90.00,
            'vat_percent' => 20,
            'vat_amount' => 15.00,
            'total' => 90.00,
            'shipping' => 0,
            'grand_total' => 90.00,
            'payment_status' => 'paid',
            'decora_status' => 'sent',
        ]);

        Storage::disk('sftp_decora_acknowledgements')->put('broken.xml', '<not-valid-xml');
        Storage::disk('sftp_decora_acknowledgements')->put(
            '788890_ORD-888.xml',
            "<?xml version=\"1.0\" encoding=\"utf-8\"?><TransferXMLDocument><OrderAcknowledgement OrderNo=\"788890\" OrderDate=\"08/12/2026\" CustomerOrderNo=\"\" CustomerReference=\"ORD-888\" RequiredDate=\"19/12/2026\" /></TransferXMLDocument>"
        );

        $summary = app(DecoraOrderAcknowledgementService::class)->sync();

        $this->assertSame(2, $summary['checked']);
        $this->assertSame(1, $summary['downloaded']);
        $this->assertSame(1, $summary['matched']);
        $this->assertCount(1, $summary['errors']);

        $order->refresh();
        $this->assertSame('acknowledged', $order->decora_status);
        $this->assertSame('788890', $order->decora_order_no);
    }

    private function createAddress(): CustomerAddress
    {
        return CustomerAddress::create([
            'first_name' => 'Test',
            'last_name' => 'Buyer',
            'email' => 'buyer@example.com',
            'phone' => '07700900000',
            'country' => 'GB',
            'address' => '1 Test Way',
            'city' => 'London',
            'zipcode' => 'SW1A 1AA',
        ]);
    }
}
