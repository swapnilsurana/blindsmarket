<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;

class OrderEmailContextService
{
    /**
     * Build rich placeholder data for order-related email templates.
     *
     * @return array<string, string|int>
     */
    public static function forOrder(Order $order, ?string $customerName = null): array
    {
        $order->loadMissing(['items.product.category', 'customerAddress', 'user']);

        $address = $order->customerAddress;
        $resolvedName = trim((string) ($customerName ?: trim(($address?->first_name ?? '') . ' ' . ($address?->last_name ?? '')) ?: ($order->user?->name ?? 'Customer')));

        $companyName = Setting::get('company_name') ?: 'Blinds Market';
        $companyAddress = Setting::get('company_address') ?: 'London, UK';
        $supportEmail = site_settings()?->contact_email ?: (string) config('mail.from.address', 'info@blindsmarket.co.uk');
        $supportPhone = site_settings()?->contact_phone ?: '';

        $orderNumber = $order->order_number ?: ('ORD-' . $order->id);
        $orderDate = ($order->created_at ?? now())->format('d M Y, H:i');
        $orderTotal = number_format((float) $order->grand_total, 2);
        $orderSubtotal = number_format((float) $order->subtotal, 2);
        $orderDiscount = number_format((float) ($order->discount_amount ?? 0), 2);
        $orderShipping = number_format((float) ($order->shipping ?? 0), 2);

        $orderUrl = route('user.orders.show', ['order' => $order->id]);
        $trackUrl = URL::signedRoute('track.order', ['order' => $order->id]);

        $deliveryAddressHtml = self::formatDeliveryAddressHtml($order);
        $orderItemsHtml = self::formatOrderItemsHtml($order);
        $orderSummaryHtml = self::formatOrderSummaryHtml(
            $order,
            $orderNumber,
            $orderDate,
            $orderItemsHtml,
            $deliveryAddressHtml
        );

        return [
            'order_id' => $order->id,
            'order_number' => $orderNumber,
            'order_reference' => $orderNumber,
            'order_date' => $orderDate,
            'order_status' => self::humanOrderStatus($order),
            'payment_status' => ucfirst((string) ($order->payment_status ?: 'paid')),
            'payment_method' => ucfirst((string) ($order->payment_method ?: 'card')),
            'payment_reference' => (string) ($order->stripe_payment_id ?: 'N/A'),
            'order_subtotal' => $orderSubtotal,
            'order_discount' => $orderDiscount,
            'order_shipping' => $orderShipping,
            'order_total' => $orderTotal,
            'order_total_formatted' => '£' . $orderTotal,
            'customer_name' => $resolvedName !== '' ? $resolvedName : 'Customer',
            'delivery_address' => $deliveryAddressHtml,
            'order_items_html' => $orderItemsHtml,
            'order_summary' => $orderSummaryHtml,
            'order_url' => $orderUrl,
            'track_url' => $trackUrl,
            'company_name' => $companyName,
            'company_address' => $companyAddress,
            'support_email' => $supportEmail,
            'support_phone' => $supportPhone,
        ];
    }

    /**
     * Build an HTML summary list of abandoned cart items.
     *
     * @param  Collection<int, Cart>  $cartItems
     */
    public static function forCartItems(Collection $cartItems): string
    {
        if ($cartItems->isEmpty()) {
            return '';
        }

        $rows = '';
        foreach ($cartItems as $item) {
            $name = e($item->product?->name ?? 'Made-to-Measure Blind');
            $qty = (int) ($item->quantity ?? 1);
            $unitPrice = (float) ($item->custom_price ?? $item->product?->price ?? 0);
            $lineTotal = number_format($unitPrice * $qty, 2);

            $attrs = is_array($item->custom_attributes)
                ? $item->custom_attributes
                : (json_decode((string) $item->custom_attributes, true) ?: []);
            $specs = self::formatSpecLines($attrs);

            $rows .= '<tr>'
                . '<td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;vertical-align:top;">'
                . '<strong>' . $name . '</strong>'
                . ($specs !== '' ? '<div style="margin-top:4px;font-size:12px;color:#4b5563;">' . $specs . '</div>' : '')
                . '</td>'
                . '<td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;text-align:center;vertical-align:top;">' . $qty . '</td>'
                . '<td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;text-align:right;vertical-align:top;white-space:nowrap;">£' . $lineTotal . '</td>'
                . '</tr>';
        }

        return '<table role="presentation" cellspacing="0" cellpadding="0" style="width:100%;border-collapse:collapse;border:1px solid #e5e7eb;margin:16px 0;font-size:14px;">'
            . '<thead><tr style="background:#f9fafb;">'
            . '<th style="padding:10px 12px;text-align:left;border-bottom:1px solid #e5e7eb;">Item</th>'
            . '<th style="padding:10px 12px;text-align:center;border-bottom:1px solid #e5e7eb;">Qty</th>'
            . '<th style="padding:10px 12px;text-align:right;border-bottom:1px solid #e5e7eb;">Total</th>'
            . '</tr></thead>'
            . '<tbody>' . $rows . '</tbody>'
            . '</table>';
    }

    public static function humanOrderStatus(Order $order): string
    {
        return match ($order->decora_status) {
            'acknowledged' => 'Confirmed with Manufacturer (In Production)',
            'sent' => 'Sent to Manufacturer',
            'queued' => 'Processing',
            'failed' => 'Processing (Manual Review)',
            default => ucfirst((string) ($order->payment_status ?: 'Processing')),
        };
    }

    private static function formatDeliveryAddressHtml(Order $order): string
    {
        $address = $order->customerAddress;
        if (!$address) {
            return 'Not provided';
        }

        $lines = array_filter([
            trim(($address->first_name ?? '') . ' ' . ($address->last_name ?? '')),
            $address->address ?? '',
            $address->apartment ?? '',
            trim(implode(', ', array_filter([$address->city ?? '', $address->state ?? '', $address->zipcode ?? '']))),
            $address->country ?? '',
            !empty($address->phone) ? 'Phone: ' . $address->phone : '',
        ], static fn (string $line): bool => trim($line) !== '');

        return implode('<br>', array_map(static fn (string $line): string => e($line), $lines));
    }

    private static function formatOrderItemsHtml(Order $order): string
    {
        if ($order->items->isEmpty()) {
            return '<p style="margin:8px 0;color:#4b5563;">No line items recorded.</p>';
        }

        $rows = '';
        foreach ($order->items as $item) {
            $productName = e($item->product?->name ?? 'Custom Blind');
            $categoryName = $item->product?->category?->name;
            $qty = (int) ($item->quantity ?? 1);
            $unitPrice = (float) ($item->price ?? 0);
            $lineTotal = number_format($unitPrice * $qty, 2);

            $attrs = json_decode((string) $item->custom_attribute, true);
            $specs = is_array($attrs) ? self::formatSpecLines($attrs) : '';

            $rows .= '<tr>'
                . '<td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;vertical-align:top;">'
                . '<strong>' . $productName . '</strong>'
                . ($categoryName ? '<div style="font-size:12px;color:#6b7280;">' . e($categoryName) . '</div>' : '')
                . ($specs !== '' ? '<div style="margin-top:4px;font-size:12px;color:#4b5563;line-height:1.5;">' . $specs . '</div>' : '')
                . '</td>'
                . '<td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;text-align:center;vertical-align:top;">' . $qty . '</td>'
                . '<td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;text-align:right;vertical-align:top;white-space:nowrap;">£' . number_format($unitPrice, 2) . '</td>'
                . '<td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;text-align:right;vertical-align:top;white-space:nowrap;">£' . $lineTotal . '</td>'
                . '</tr>';
        }

        return '<table role="presentation" cellspacing="0" cellpadding="0" style="width:100%;border-collapse:collapse;border:1px solid #e5e7eb;font-size:14px;">'
            . '<thead><tr style="background:#f9fafb;">'
            . '<th style="padding:10px 12px;text-align:left;border-bottom:1px solid #e5e7eb;">Item &amp; Specifications</th>'
            . '<th style="padding:10px 12px;text-align:center;border-bottom:1px solid #e5e7eb;">Qty</th>'
            . '<th style="padding:10px 12px;text-align:right;border-bottom:1px solid #e5e7eb;">Unit Price</th>'
            . '<th style="padding:10px 12px;text-align:right;border-bottom:1px solid #e5e7eb;">Total</th>'
            . '</tr></thead>'
            . '<tbody>' . $rows . '</tbody>'
            . '</table>';
    }

    /**
     * @param  array<string, mixed>  $attrs
     */
    private static function formatSpecLines(array $attrs): string
    {
        $parts = [];

        foreach ($attrs as $key => $value) {
            if ($key === 'Selected Options' && is_array($value)) {
                foreach ($value as $optionName => $optionData) {
                    $optionVal = is_array($optionData) ? ($optionData['value'] ?? '') : $optionData;
                    if ($optionVal !== '' && $optionVal !== null) {
                        $parts[] = e((string) $optionName) . ': ' . e((string) $optionVal);
                    }
                }
                continue;
            }

            if (is_array($value)) {
                $joined = implode(', ', array_filter(array_map(
                    static fn ($v): string => is_scalar($v) ? (string) $v : '',
                    $value
                )));
                if ($joined !== '') {
                    $parts[] = e(ucfirst((string) $key)) . ': ' . e($joined);
                }
                continue;
            }

            if ($value !== '' && $value !== null) {
                $parts[] = e(ucfirst((string) $key)) . ': ' . e((string) $value);
            }
        }

        return implode(' &bull; ', $parts);
    }

    private static function formatOrderSummaryHtml(
        Order $order,
        string $orderNumber,
        string $orderDate,
        string $orderItemsHtml,
        string $deliveryAddressHtml
    ): string {
        $subtotal = number_format((float) $order->subtotal, 2);
        $discount = (float) ($order->discount_amount ?? 0);
        $shipping = number_format((float) ($order->shipping ?? 0), 2);
        $priorityFee = (float) ($order->priority_fee ?? 0);
        $grandTotal = number_format((float) $order->grand_total, 2);

        $totalsRows = '<tr><td style="padding:4px 0;color:#4b5563;">Items Subtotal</td><td style="padding:4px 0;text-align:right;">£' . $subtotal . '</td></tr>';

        if ($discount > 0) {
            $couponLabel = $order->coupon_code ? ' (Coupon: ' . e($order->coupon_code) . ')' : '';
            $totalsRows .= '<tr><td style="padding:4px 0;color:#b91c1c;">Discount' . $couponLabel . '</td><td style="padding:4px 0;text-align:right;color:#b91c1c;">-£' . number_format($discount, 2) . '</td></tr>';
        }

        $totalsRows .= '<tr><td style="padding:4px 0;color:#4b5563;">Delivery</td><td style="padding:4px 0;text-align:right;">£' . $shipping . '</td></tr>';

        if ($order->priority_service) {
            $dispatchNote = $order->priority_dispatch_date
                ? ' (Est. dispatch ' . e($order->priority_dispatch_date->format('d M Y')) . ')'
                : '';
            $totalsRows .= '<tr><td style="padding:4px 0;color:#4b5563;">Priority Service' . $dispatchNote . '</td><td style="padding:4px 0;text-align:right;">£' . number_format($priorityFee, 2) . '</td></tr>';
        }

        $totalsRows .= '<tr><td style="padding:8px 0 0;border-top:1px solid #d1d5db;font-weight:bold;">Total (incl. VAT)</td><td style="padding:8px 0 0;border-top:1px solid #d1d5db;text-align:right;font-weight:bold;">£' . $grandTotal . '</td></tr>';

        return '<div style="margin:18px 0;padding:16px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;">'
            . '<table role="presentation" cellspacing="0" cellpadding="0" style="width:100%;font-size:14px;margin-bottom:12px;">'
            . '<tr><td><strong>Order Reference:</strong> ' . e($orderNumber) . ' (ID #' . e((string) $order->id) . ')</td>'
            . '<td style="text-align:right;"><strong>Placed:</strong> ' . e($orderDate) . '</td></tr>'
            . '<tr><td><strong>Payment Status:</strong> ' . e(ucfirst((string) ($order->payment_status ?: 'paid'))) . '</td>'
            . '<td style="text-align:right;"><strong>Method:</strong> ' . e(ucfirst((string) ($order->payment_method ?: 'card'))) . '</td></tr>'
            . '</table>'
            . $orderItemsHtml
            . '<table role="presentation" cellspacing="0" cellpadding="0" style="width:100%;font-size:14px;margin-top:12px;">'
            . $totalsRows
            . '</table>'
            . '<div style="margin-top:14px;padding-top:12px;border-top:1px solid #e5e7eb;font-size:13px;color:#374151;">'
            . '<strong>Delivery Address:</strong><br>' . $deliveryAddressHtml
            . '</div>'
            . '</div>';
    }
}
