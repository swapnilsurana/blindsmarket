<?php

namespace App\Filament\Resources\Offers\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Forms\Components\RichEditor;
use Illuminate\Support\Str;

class OfferForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
               TextInput::make('title')
                ->label('Offer Title')
                ->required()
                ->live(onBlur: true) // IMPORTANT
                ->afterStateUpdated(function ($state, callable $set) {
                    $set('slug', Str::slug($state));
                }),

					TextInput::make('slug')
                ->label('Slug')
                ->required()
                ->unique(
        table: 'offers',
        column: 'slug',
        ignoreRecord: true
    )
                ->helperText('Auto-generated from title, you can edit it')
                ->maxLength(255),
					   TextInput::make('value')
                    ->required()
					 ->label('Value(percentage/fixed)')
                    ->numeric()
                    ->default(0.0),     Select::make('type')
                    ->options(['percentage' => 'Percentage', 'fixed' => 'Fixed'])
                    ->default('percentage')
                    ->required(),
                RichEditor::make('description')
					->toolbarButtons(
					        ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link','h2', 'h3', 'alignStart', 'alignCenter', 'alignEnd','blockquote', 'codeBlock', 'bulletList', 'orderedList', 'table', 'attachFiles','undo', 'redo','source-ai',              // HTML Source editor button)   // AI Transform button
])
					->required()
					->columnSpanFull(),
					 FileUpload::make('image')
					->label('Offer Image')
					->image()
					->imageEditor() // optional cropper
					->directory('offers')
					->visibility('public')
					->required(false)
					->columnSpanFull(),
           Select::make('applicability')
						->options([
							'cart' => 'Cart',
							'product' => 'Products',
							'category' => 'Categories'
						])
						->required()
						->live(),
            
	Select::make('applicable_products')
							->multiple()
							->options(\App\Models\Product::pluck('name','id'))
							->visible(fn ($get) => $get('applicability') === 'product'),
                        Select::make('applicable_categories')
							->multiple()
							->options(\App\Models\Category::pluck('name','id'))
							->visible(fn ($get) => $get('applicability') === 'category'),

TextInput::make('usage_limit')
    ->numeric(),
TextInput::make('usage_limit_per_user')
    ->numeric(),
TextInput::make('min_order_value')
->required()
    ->numeric(),

Toggle::make('is_stackable')
    ->label('Stackable'),
Toggle::make('auto_apply')
    ->label('Auto Apply'),

TextInput::make('priority')
    ->numeric()
    ->default(1),

DatePicker::make('starts_at'),

DatePicker::make('ends_at'),




               Toggle::make('is_active')
    ->required(),
                Toggle::make('email_notification')
				->label('Notify Customers'),
            ]);
    }
}
