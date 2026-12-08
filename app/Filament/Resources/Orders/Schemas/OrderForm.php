<?php

namespace App\Filament\Resources\Orders\Schemas;

use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Customer & Delivery Address')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Placeholder::make('customer_name_display')
                            ->label('Customer Name')
                            ->content(function ($record): string {
                                if (! $record) {
                                    return '-';
                                }
                                if ($record->customerAddress) {
                                    $full = trim("{$record->customerAddress->first_name} {$record->customerAddress->last_name}");
                                    if ($full !== '') {
                                        return $full;
                                    }
                                }

                                return $record->user?->name ?? '-';
                            }),

                        Placeholder::make('customer_email_display')
                            ->label('Email / Phone')
                            ->content(function ($record): string {
                                if (! $record) {
                                    return '-';
                                }
                                $email = $record->customerAddress?->email ?: ($record->user?->email ?: '-');
                                $phone = $record->customerAddress?->phone ?: '-';

                                return "{$email} / {$phone}";
                            }),

                        Placeholder::make('customerAddress.full_address')
                            ->label('Delivery Address')
                            ->columnSpanFull()
                            ->content(fn ($record) => $record?->customerAddress
                                ? "{$record->customerAddress->first_name} {$record->customerAddress->last_name}
{$record->customerAddress->address} {$record->customerAddress->apartment}
{$record->customerAddress->city}, {$record->customerAddress->state}
{$record->customerAddress->country} - {$record->customerAddress->zipcode}"
                                : 'No address found'
                            ),
                    ]),

                Section::make('Decora SFTP Fulfillment & XML')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Placeholder::make('decora_status_display')
                            ->label('Decora SFTP Status')
                            ->content(function ($record): string {
                                if (! $record) {
                                    return 'N/A';
                                }

                                return match ($record->decora_status) {
                                    'acknowledged' => 'Acknowledged by Decora' . ($record->decora_acknowledged_at ? ' (' . $record->decora_acknowledged_at->format('Y-m-d H:i:s') . ')' : ''),
                                    'sent' => 'Sent to Decora' . ($record->decora_sent_at ? ' (' . $record->decora_sent_at->format('Y-m-d H:i:s') . ')' : ''),
                                    'queued' => 'Queued for SFTP upload',
                                    'retrying' => 'Retrying SFTP upload',
                                    'failed' => 'Upload Failed',
                                    default => 'Legacy / Not Tracked',
                                };
                            }),

                        Placeholder::make('order_xml')
                            ->label('Order XML')
                            ->content(function ($record) {
                                if (! $record) {
                                    return 'N/A';
                                }

                                $fileName = $record->decora_xml_file ?: "EDI-EASY02-{$record->id}.xml";
                                $year = ($record->created_at ?? now())->format('Y');
                                $month = ($record->created_at ?? now())->format('m');
                                $path = "order_xml/{$year}/{$month}/{$fileName}";

                                if (Storage::disk('public')->exists($path)) {
                                    $url = asset("storage/{$path}");

                                    return new HtmlString(
                                        "<a href='{$url}' target='_blank' style='color:blue; text-decoration:underline;'>{$fileName}</a>"
                                    );
                                }

                                return 'File not found';
                            }),

                        Placeholder::make('decora_order_no_display')
                            ->label('Decora Order No(s)')
                            ->content(fn ($record): string => $record?->decora_order_no ?: '-'),

                        Placeholder::make('decora_acknowledgements_display')
                            ->label('Order Acknowledgements')
                            ->content(fn ($record) => \App\Filament\Resources\Orders\OrderResource::formatDecoraAcknowledgementsHtml($record)),

                        Placeholder::make('decora_error_display')
                            ->label('Last SFTP Error')
                            ->columnSpanFull()
                            ->visible(fn ($record) => filled($record?->decora_error))
                            ->content(fn ($record) => $record?->decora_error ?? '-'),
                    ]),

                Section::make('Ordered Blinds & Specifications')
                    ->columnSpanFull()
                    ->visible(fn ($record) => $record !== null)
                    ->schema([
                        View::make('admin.orders.order-items-summary')
                            ->columnSpanFull(),
                    ]),

                Section::make('Order & Payment Fields')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('customer_id')
                            ->required()
                            ->numeric(),

                        TextInput::make('user_id')
                            ->numeric(),

                        TextInput::make('order_number')
                            ->required(),

                        TextInput::make('subtotal')
                            ->required()
                            ->numeric(),

                        TextInput::make('vat_percent')
                            ->required()
                            ->numeric(),

                        TextInput::make('vat_amount')
                            ->required()
                            ->numeric(),

                        TextInput::make('total')
                            ->required()
                            ->numeric(),

                        TextInput::make('coupon_code'),

                        TextInput::make('discount_amount')
                            ->numeric(),

                        TextInput::make('offer_discount')
                            ->numeric(),

                        TextInput::make('applied_offers_display')
                            ->label('Applied Offers')
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(function ($state, $record) {
                                if (! $record || ! $record->offer_id) {
                                    return 'No offers applied';
                                }

                                $offers = $record->applied_offers;

                                if ($offers->isEmpty()) {
                                    return 'No offers applied';
                                }

                                return $offers->pluck('title')->implode(', ');
                            }),

                        TextInput::make('shipping')
                            ->numeric()
                            ->default(0)
                            ->required(),

                        TextInput::make('grand_total')
                            ->required()
                            ->numeric(),

                        TextInput::make('priority_service')
                            ->label('Priority Service')
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No'),

                        TextInput::make('priority_fee')
                            ->label('Priority Fee')
                            ->numeric(),

                        TextInput::make('priority_dispatch_date')
                            ->label('Priority Dispatch Date'),

                        TextInput::make('payment_status')
                            ->required()
                            ->default('pending'),

                        TextInput::make('payment_method'),

                        TextInput::make('stripe_payment_id'),
                    ]),
            ]);
    }
}
