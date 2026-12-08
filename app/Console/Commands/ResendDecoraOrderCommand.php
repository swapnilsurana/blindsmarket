<?php

namespace App\Console\Commands;

use App\Jobs\SendOrderXmlToDecora;
use App\Models\Order;
use App\Services\DecoraEdiXmlBuilder;
use Illuminate\Console\Command;
use Throwable;

class ResendDecoraOrderCommand extends Command
{
    protected $signature = 'decora:resend-order
        {order_id : The Order ID / PurchaseOrderNumber_ to regenerate and resubmit}
        {--sync : Upload immediately instead of queueing}';

    protected $description = 'Regenerate Decora EDI XML for an order using the latest spec and queue/upload to Decora SFTP.';

    public function handle(DecoraEdiXmlBuilder $builder): int
    {
        $orderId = (int) $this->argument('order_id');
        $order = Order::with(['items.product.category', 'customerAddress'])->find($orderId);

        if (! $order) {
            $this->error("Order #{$orderId} not found.");

            return self::FAILURE;
        }

        try {
            $result = $builder->regenerateAndWriteForOrder($order);
        } catch (Throwable $e) {
            $order->update([
                'decora_status' => 'failed',
                'decora_error' => $e->getMessage(),
            ]);

            $this->error("Failed to regenerate XML for Order #{$orderId}: {$e->getMessage()}");

            return self::FAILURE;
        }

        $order->update([
            'decora_status' => 'queued',
            'decora_xml_file' => $result['fileName'],
            'decora_error' => null,
        ]);

        if ($this->option('sync')) {
            SendOrderXmlToDecora::dispatchSync($order->id, $result['localPath'], $result['fileName']);
            $this->info("Regenerated and uploaded {$result['fileName']} to Decora SFTP (" . config('filesystems.disks.sftp_decora.root') . ').');
        } else {
            SendOrderXmlToDecora::dispatch($order->id, $result['localPath'], $result['fileName']);
            $this->info("Regenerated and queued {$result['fileName']} for Decora SFTP upload.");
        }

        return self::SUCCESS;
    }
}
