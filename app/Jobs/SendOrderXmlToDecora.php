<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class SendOrderXmlToDecora implements ShouldQueue
{
    use Queueable;

    /**
     * Maximum number of upload attempts before moving to failed_jobs.
     */
    public int $tries = 5;

    /**
     * Backoff delays in seconds between retry attempts.
     *
     * @var array<int, int>
     */
    public array $backoff = [10, 60, 300, 900];

    public function __construct(
        public int $orderId,
        public string $localPath,
        public string $remoteFileName,
    ) {}

    public function handle(): void
    {
        $publicDisk = Storage::disk('public');

        if (! $publicDisk->exists($this->localPath)) {
            $message = "Local XML file not found on public disk at: {$this->localPath} (Order #{$this->orderId})";
            Log::error($message, [
                'order_id' => $this->orderId,
                'local_path' => $this->localPath,
                'remote_file_name' => $this->remoteFileName,
            ]);

            throw new RuntimeException($message);
        }

        $xmlContent = $publicDisk->get($this->localPath);

        if ($xmlContent === null || $xmlContent === '') {
            $message = "Local XML file is empty at: {$this->localPath} (Order #{$this->orderId})";
            Log::error($message, [
                'order_id' => $this->orderId,
                'local_path' => $this->localPath,
            ]);

            throw new RuntimeException($message);
        }

        try {
            $uploaded = Storage::disk('sftp_decora')->put($this->remoteFileName, $xmlContent);

            if (! $uploaded) {
                throw new RuntimeException("SFTP upload returned false for {$this->remoteFileName}");
            }

            Log::info('Decora order XML uploaded via SFTP.', [
                'order_id' => $this->orderId,
                'local_path' => $this->localPath,
                'remote_file_name' => $this->remoteFileName,
            ]);

            $this->updateOrderDecoraStatus([
                'decora_status' => 'sent',
                'decora_xml_file' => $this->remoteFileName,
                'decora_sent_at' => now(),
                'decora_error' => null,
            ]);
        } catch (Throwable $e) {
            $this->updateOrderDecoraStatus([
                'decora_status' => 'retrying',
                'decora_xml_file' => $this->remoteFileName,
                'decora_error' => $e->getMessage(),
            ]);

            Log::error('Failed to upload Decora order XML via SFTP.', [
                'order_id' => $this->orderId,
                'local_path' => $this->localPath,
                'remote_file_name' => $this->remoteFileName,
                'attempt' => $this->attempts(),
                'max_tries' => $this->tries,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->updateOrderDecoraStatus([
            'decora_status' => 'failed',
            'decora_xml_file' => $this->remoteFileName,
            'decora_error' => $exception?->getMessage(),
        ]);

        Log::critical('Decora SFTP upload permanently failed after all retries.', [
            'order_id' => $this->orderId,
            'local_path' => $this->localPath,
            'remote_file_name' => $this->remoteFileName,
            'error' => $exception?->getMessage(),
        ]);
    }

    /**
     * Persist Decora SFTP status back onto the Order record when the orders table is present.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function updateOrderDecoraStatus(array $attributes): void
    {
        try {
            if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'decora_status')) {
                Order::where('id', $this->orderId)->update($attributes);
            }
        } catch (Throwable $e) {
            Log::warning('Unable to update Order Decora status.', [
                'order_id' => $this->orderId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
