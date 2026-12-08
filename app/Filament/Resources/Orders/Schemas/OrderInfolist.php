<?php

namespace App\Filament\Resources\Orders\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Customer & Delivery Address')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('customer_full_name')
                            ->label('Customer Name')
                            ->state(function ($record): string {
                                if ($record->customerAddress) {
                                    $full = trim("{$record->customerAddress->first_name} {$record->customerAddress->last_name}");
                                    if ($full !== '') {
                                        return $full;
                                    }
                                }

                                return $record->user?->name ?? '-';
                            }),

                        TextEntry::make('customer_email')
                            ->label('Email')
                            ->state(fn ($record) => $record->customerAddress?->email ?: ($record->user?->email ?: '-')),

                        TextEntry::make('customerAddress.phone')
                            ->label('Phone')
                            ->placeholder('-'),

                        TextEntry::make('delivery_address')
                            ->label('Delivery Address')
                            ->state(function ($record): string {
                                $addr = $record->customerAddress;
                                if (! $addr) {
                                    return 'No address found';
                                }

                                $parts = array_filter([
                                    $addr->address,
                                    $addr->apartment,
                                    $addr->city,
                                    $addr->state,
                                    $addr->zipcode,
                                    $addr->country,
                                ], fn ($v) => filled($v));

                                return implode(', ', $parts);
                            })
                            ->columnSpanFull(),
                    ]),

                Section::make('Decora Fulfillment & XML')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('decora_status')
                            ->label('Decora SFTP Status')
                            ->badge()
                            ->state(fn ($record) => $record->decora_status ?: 'not_tracked')
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'acknowledged' => 'Acknowledged by Decora',
                                'sent' => 'Sent to Decora',
                                'queued' => 'Queued for SFTP',
                                'retrying' => 'Retrying SFTP',
                                'failed' => 'Upload Failed',
                                default => 'Legacy / Not Tracked',
                            })
                            ->color(fn (string $state): string => match ($state) {
                                'acknowledged', 'sent' => 'success',
                                'queued', 'retrying' => 'warning',
                                'failed' => 'danger',
                                default => 'gray',
                            }),

                        TextEntry::make('decora_sent_at')
                            ->label('Sent to Decora At')
                            ->dateTime()
                            ->placeholder('Not sent yet'),

                        TextEntry::make('decora_order_no')
                            ->label('Decora Order No(s)')
                            ->placeholder('Awaiting acknowledgement'),

                        TextEntry::make('decora_acknowledged_at')
                            ->label('Acknowledged At')
                            ->dateTime()
                            ->placeholder('Awaiting acknowledgement'),

                        TextEntry::make('order_xml')
                            ->label('Order XML File')
                            ->state(function ($record) {
                                $fileName = $record->decora_xml_file ?: "EDI-EASY02-{$record->id}.xml";
                                $year = ($record->created_at ?? now())->format('Y');
                                $month = ($record->created_at ?? now())->format('m');
                                $path = "order_xml/{$year}/{$month}/{$fileName}";

                                if (Storage::disk('public')->exists($path)) {
                                    $url = asset("storage/{$path}");

                                    return new HtmlString(
                                        "<a href='{$url}' target='_blank' class='text-primary-600 underline'>{$fileName}</a>"
                                    );
                                }

                                return 'XML file not found on disk';
                            }),

                        TextEntry::make('decora_acknowledgements')
                            ->label('Order Acknowledgements')
                            ->state(fn ($record) => \App\Filament\Resources\Orders\OrderResource::formatDecoraAcknowledgementsHtml($record)),

                        TextEntry::make('decora_error')
                            ->label('Last SFTP Error')
                            ->visible(fn ($record) => filled($record->decora_error))
                            ->color('danger')
                            ->columnSpanFull(),
                    ]),

                Section::make('Ordered Blinds & Specifications')
                    ->columnSpanFull()
                    ->schema([
                        ViewEntry::make('ordered_items_summary')
                            ->hiddenLabel()
                            ->view('admin.orders.order-items-summary'),
                    ]),

                Section::make('Order & Payment Summary')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('order_number')
                            ->label('Order Number'),

                        TextEntry::make('created_at')
                            ->label('Ordered On')
                            ->dateTime()
                            ->placeholder('-'),

                        TextEntry::make('payment_status')
                            ->label('Payment Status')
                            ->badge()
                            ->color(fn (?string $state): string => match ($state) {
                                'paid' => 'success',
                                'failed' => 'danger',
                                default => 'warning',
                            }),

                        TextEntry::make('payment_method')
                            ->label('Payment Method')
                            ->placeholder('-'),

                        TextEntry::make('stripe_payment_id')
                            ->label('Stripe Payment ID')
                            ->copyable()
                            ->placeholder('-'),

                        TextEntry::make('coupon_code')
                            ->label('Coupon Code')
                            ->placeholder('-'),

                        TextEntry::make('subtotal')
                            ->label('Items Total (incl. VAT)')
                            ->money('GBP'),

                        TextEntry::make('offer_discount')
                            ->label('Offer Discount')
                            ->money('GBP'),

                        TextEntry::make('discount_amount')
                            ->label('Total Discount')
                            ->money('GBP'),

                        TextEntry::make('shipping')
                            ->label('Shipping')
                            ->money('GBP'),

                        TextEntry::make('priority_service')
                            ->label('Priority Service')
                            ->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No'),

                        TextEntry::make('priority_fee')
                            ->label('Priority Fee')
                            ->money('GBP'),

                        TextEntry::make('priority_dispatch_date')
                            ->label('Priority Dispatch Date')
                            ->date()
                            ->placeholder('-'),

                        TextEntry::make('vat_amount')
                            ->label('Included VAT (20%)')
                            ->money('GBP'),

                        TextEntry::make('grand_total')
                            ->label('Grand Total (incl. VAT)')
                            ->money('GBP'),
                    ]),
            ]);
    }
}
