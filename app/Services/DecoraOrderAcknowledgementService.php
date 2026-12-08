<?php

namespace App\Services;

use App\Models\DecoraOrderAcknowledgement;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use SimpleXMLElement;
use Throwable;

class DecoraOrderAcknowledgementService
{
    public const DISK_NAME = 'sftp_decora_acknowledgements';

    /**
     * Download and import new Decora order acknowledgement XMLs from SFTP.
     *
     * @return array{checked: int, downloaded: int, matched: int, skipped: int, errors: array<int, string>}
     */
    public function sync(bool $force = false): array
    {
        $remoteDisk = Storage::disk(self::DISK_NAME);
        $publicDisk = Storage::disk('public');

        $files = $remoteDisk->files('/');
        $xmlFiles = array_values(array_filter(
            $files,
            static fn (string $path): bool => strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'xml'
        ));

        $summary = [
            'checked' => count($xmlFiles),
            'downloaded' => 0,
            'matched' => 0,
            'skipped' => 0,
            'errors' => [],
        ];

        foreach ($xmlFiles as $remotePath) {
            $baseName = basename($remotePath);

            try {
                $existing = DecoraOrderAcknowledgement::where('remote_file_name', $baseName)->first();

                if (! $force && $existing && $publicDisk->exists($existing->local_path)) {
                    $summary['skipped']++;

                    continue;
                }

                $xmlContent = $remoteDisk->get($remotePath);
                if ($xmlContent === null || trim($xmlContent) === '') {
                    throw new RuntimeException("Remote acknowledgement file is empty: {$baseName}");
                }

                $parsed = $this->parseXml($xmlContent, $baseName);
                $yearMonth = ($parsed['order_date'] ?? now())->format('Y/m');
                $localPath = "order_acknowledgements/{$yearMonth}/{$baseName}";

                $publicDisk->put($localPath, $xmlContent);

                $order = $this->resolveOrder(
                    $parsed['customer_order_no'],
                    $parsed['customer_reference']
                );

                DecoraOrderAcknowledgement::updateOrCreate(
                    ['remote_file_name' => $baseName],
                    [
                        'order_id' => $order?->id,
                        'local_path' => $localPath,
                        'decora_order_no' => $parsed['decora_order_no'],
                        'customer_order_no' => $parsed['customer_order_no'],
                        'customer_reference' => $parsed['customer_reference'],
                        'order_date' => $parsed['order_date']?->toDateString(),
                        'required_date' => $parsed['required_date']?->toDateString(),
                        'nett_total' => $parsed['nett_total'],
                        'vat_total' => $parsed['vat_total'],
                        'gross_total' => $parsed['gross_total'],
                        'header_attributes' => $parsed['header_attributes'],
                        'details' => $parsed['details'],
                        'downloaded_at' => now(),
                    ]
                );

                $summary['downloaded']++;

                if ($order) {
                    $this->updateOrderAcknowledgementState($order);
                    $summary['matched']++;
                }

                Log::info('Decora order acknowledgement downloaded from SFTP.', [
                    'remote_file' => $baseName,
                    'local_path' => $localPath,
                    'order_id' => $order?->id,
                    'decora_order_no' => $parsed['decora_order_no'],
                ]);
            } catch (Throwable $e) {
                $message = "{$baseName}: {$e->getMessage()}";
                $summary['errors'][] = $message;

                Log::error('Failed to process Decora order acknowledgement.', [
                    'remote_file' => $baseName,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $summary;
    }

    /**
     * Parse a Decora OrderAcknowledgement XML document.
     *
     * @return array{
     *     decora_order_no: ?string,
     *     customer_order_no: ?string,
     *     customer_reference: ?string,
     *     order_date: ?Carbon,
     *     required_date: ?Carbon,
     *     nett_total: ?float,
     *     vat_total: ?float,
     *     gross_total: ?float,
     *     header_attributes: array<string, string>,
     *     details: array<int, array<string, string>>
     * }
     */
    public function parseXml(string $xmlContent, string $fileName = 'acknowledgement.xml'): array
    {
        $root = $this->loadSimpleXml($xmlContent, $fileName);

        $ackElement = $root->getName() === 'OrderAcknowledgement'
            ? $root
            : ($root->OrderAcknowledgement[0] ?? null);

        if (! $ackElement instanceof SimpleXMLElement) {
            throw new RuntimeException("Missing <OrderAcknowledgement> element in {$fileName}");
        }

        $headerAttributes = $this->attributesToArray($ackElement);
        $details = [];
        $nettSum = 0.0;
        $vatSum = 0.0;
        $grossSum = 0.0;
        $hasTotals = false;

        foreach ($ackElement->Detail as $detailElement) {
            $detail = $this->attributesToArray($detailElement);
            $details[] = $detail;

            if (isset($detail['NettPrice']) && is_numeric($detail['NettPrice'])) {
                $nettSum += (float) $detail['NettPrice'];
                $hasTotals = true;
            }
            if (isset($detail['VAT']) && is_numeric($detail['VAT'])) {
                $vatSum += (float) $detail['VAT'];
                $hasTotals = true;
            }
            if (isset($detail['Total']) && is_numeric($detail['Total'])) {
                $grossSum += (float) $detail['Total'];
                $hasTotals = true;
            }
        }

        return [
            'decora_order_no' => $this->nonEmptyOrNull($headerAttributes['OrderNo'] ?? null),
            'customer_order_no' => $this->nonEmptyOrNull($headerAttributes['CustomerOrderNo'] ?? null),
            'customer_reference' => $this->nonEmptyOrNull($headerAttributes['CustomerReference'] ?? null),
            'order_date' => $this->parseDate($headerAttributes['OrderDate'] ?? null),
            'required_date' => $this->parseDate($headerAttributes['RequiredDate'] ?? null),
            'nett_total' => $hasTotals ? round($nettSum, 2) : null,
            'vat_total' => $hasTotals ? round($vatSum, 2) : null,
            'gross_total' => $hasTotals ? round($grossSum, 2) : null,
            'header_attributes' => $headerAttributes,
            'details' => $details,
        ];
    }

    private function loadSimpleXml(string $xmlContent, string $fileName): SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);

        try {
            libxml_clear_errors();
            $xml = simplexml_load_string($xmlContent, SimpleXMLElement::class, LIBXML_NONET);

            if ($xml === false) {
                $sanitized = preg_replace('/&(?!#?\w+;)/', '&amp;', $xmlContent);
                if (is_string($sanitized) && $sanitized !== $xmlContent) {
                    libxml_clear_errors();
                    $xml = simplexml_load_string($sanitized, SimpleXMLElement::class, LIBXML_NONET);
                }
            }

            if (! $xml instanceof SimpleXMLElement) {
                $errors = array_map(
                    static fn ($err): string => trim($err->message),
                    libxml_get_errors()
                );
                $detail = $errors !== [] ? implode('; ', $errors) : 'Invalid XML';

                throw new RuntimeException("Unable to parse XML in {$fileName}: {$detail}");
            }

            return $xml;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    /**
     * @return array<string, string>
     */
    private function attributesToArray(SimpleXMLElement $element): array
    {
        $result = [];
        foreach ($element->attributes() ?? [] as $key => $value) {
            $result[(string) $key] = trim((string) $value);
        }

        return $result;
    }

    private function parseDate(?string $value): ?Carbon
    {
        $value = $this->nonEmptyOrNull($value);
        if ($value === null) {
            return null;
        }

        foreach (['d/m/Y', 'Y-m-d', 'd-m-Y'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $value);
                if ($parsed !== false) {
                    return $parsed->startOfDay();
                }
            } catch (Throwable) {
                // Try next format.
            }
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    private function resolveOrder(?string $customerOrderNo, ?string $customerReference): ?Order
    {
        if ($customerOrderNo !== null && ctype_digit($customerOrderNo)) {
            $order = Order::find((int) $customerOrderNo);
            if ($order) {
                return $order;
            }
        }

        if ($customerReference !== null) {
            $order = Order::where('order_number', $customerReference)->first();
            if ($order) {
                return $order;
            }
        }

        if ($customerOrderNo !== null) {
            return Order::where('order_number', $customerOrderNo)->first();
        }

        return null;
    }

    private function updateOrderAcknowledgementState(Order $order): void
    {
        $orderNos = $order->decoraAcknowledgements()
            ->pluck('decora_order_no')
            ->filter(static fn ($val): bool => filled($val))
            ->unique()
            ->values()
            ->all();

        $order->update([
            'decora_status' => 'acknowledged',
            'decora_order_no' => $orderNos !== [] ? implode(', ', $orderNos) : $order->decora_order_no,
            'decora_acknowledged_at' => $order->decora_acknowledged_at ?? now(),
            'decora_error' => null,
        ]);
    }

    private function nonEmptyOrNull(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
