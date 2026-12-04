<?php

namespace App\Filament\Resources\Coupons\Schemas;
use Filament\Schemas\Schema;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                /* ===============================
                 | Basic Coupon Information
                 ===============================*/

                Section::make('Basic Information')
                    ->schema([
                        TextInput::make('code')
                            ->required()
                            ->unique(ignoreRecord: true),

                        Select::make('type')
                            ->options([
                                'percentage' => 'Percentage',
                                'fixed' => 'Fixed',
                            ])
                            ->default('fixed')
                            ->required(),

                        TextInput::make('value')
						    ->label('Value(percentage/fixed)')
                            ->required()
                            ->numeric()
                            ->default(0.0),

                        TextInput::make('usage_limit')
                            ->numeric()
                            ->default(null),

                        TextInput::make('used_count')
                            ->numeric()
                            ->default(0)
                            ->disabled(), // prevent manual editing
							
                    ]),
				

                /* ===============================
                 | Date & Status
                 ===============================*/

                Section::make('Validity')
                    ->schema([
                        DatePicker::make('starts_at'),

                        DatePicker::make('ends_at'),

                        Toggle::make('is_active')
                            ->required()
                            ->default(true),
                    ]),

                /* ===============================
                 | Advanced Conditions
                 ===============================*/

                Section::make('Advanced Conditions')
                    ->schema([
						
						Select::make('applicability')
						->options([
							'cart' => 'Cart',
							'product' => 'Products',
							'category' => 'Categories'
						])
						->required()
						->live(),

                        TextInput::make('minimum_order_amount')
						->required()
                            ->numeric()
                            ->label('Minimum Cart Amount'),

                        TextInput::make('maximum_discount_amount')
                            ->numeric()
                            ->label('Maximum Discount Cap'),

                        TextInput::make('usage_per_user')
                            ->numeric()
                            ->label('Usage Per User'),

                        Toggle::make('first_time_user_only')
                            ->label('First Time Users Only'),
						Select::make('applicable_products')
							->multiple()
							->options(\App\Models\Product::pluck('name','id'))
							->visible(fn ($get) => $get('applicability') === 'product'),
                        Select::make('applicable_categories')
							->multiple()
							->options(\App\Models\Category::pluck('name','id'))
							->visible(fn ($get) => $get('applicability') === 'category'),

                      
						Toggle::make('email_notification')
                            ->label('Notify Customers'),
                    ]),

            ]);
    }
}
