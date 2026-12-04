<?php
namespace App\Filament\Resources\Orders\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Schema;
class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                /* ========================
                 | Order Info
                 ======================== */
                TextInput::make('customer_id')
                    ->required()
                    ->numeric(),

                TextInput::make('user_id')
                    ->numeric(),

                TextInput::make('order_number')
                    ->required(),


            
                /* ========================
                 | Pricing
                 ======================== */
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
				TextInput::make('coupon_code')
                    ->required(),
				TextInput::make('discount_amount')
                    ->required()
                    ->numeric(),
				TextInput::make('offer_discount')
                    ->required()
                    ->numeric(),
					TextInput::make('applied_offers_display')
    ->label('Applied Offers')
    ->disabled() // read-only
    ->dehydrated(false) // prevent saving to DB
    ->formatStateUsing(function ($state, $record) {

        if (!$record || !$record->offer_id) {
            return 'No offers applied';
        }

        $offers = $record->applied_offers;

        if ($offers->isEmpty()) {
            return 'No offers applied';
        }

        return $offers
            ->pluck('title')
            ->implode(', ');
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

                /* ========================
                 | Payment
                 ======================== */
                TextInput::make('payment_status')
                    ->required()
                    ->default('pending'),

                TextInput::make('payment_method'),

                TextInput::make('stripe_payment_id'),
                TextInput::make('stripe_payment_id'),
				Placeholder::make('order_xml')
    ->label('Order XML')
    ->content(function ($record) {

        if (!$record) return 'N/A';

        $fileName = "EDI-EASY02-{$record->id}.xml";

        $year = $record->created_at->format('Y');
        $month = $record->created_at->format('m');

        $path = "order_xml/{$year}/{$month}/{$fileName}";

        // Public URL (requires storage:link)
        $url = asset("storage/{$path}");

        // Check if file exists
        if (\Storage::disk('public')->exists($path)) {
            return new \Illuminate\Support\HtmlString(
                "<a href='{$url}' target='_blank' style='color:blue; text-decoration:underline;'>{$fileName}</a>"
            );
        }

        return 'File not found';
    }),
				    /* ========================
                 | Shipping Address (READ-ONLY)
                 ======================== */
                Section::make('Shipping Address')
                    ->schema([
                        Placeholder::make('customerAddress.full_address')
                            ->label('Address')
                            ->content(fn ($record) => $record->customerAddress
                                ? "{$record->customerAddress->first_name} {$record->customerAddress->last_name}
{$record->customerAddress->address}
{$record->customerAddress->city}, {$record->customerAddress->state}
{$record->customerAddress->country} - {$record->customerAddress->zipcode}
Phone: {$record->customerAddress->phone}"
                                : 'No address found'
                            ),
                    ])
                    ->columns(2)
                    ->collapsed(), // optional: keeps form clean


            ]);
    }
}
