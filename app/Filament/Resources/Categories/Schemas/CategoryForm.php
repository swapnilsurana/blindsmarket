<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\View;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\MultiSelect;

use App\Models\Category;
use App\Models\Tag;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            Tabs::make('Category Tabs')
                ->columnSpanFull()
                ->tabs([

                    /* =================================================
                     * TAB 1: CATEGORY DETAILS
                     * ================================================= */
                    Tab::make('Category Details')
                        ->schema([

                            TextInput::make('name')
                                ->required()
                                ->maxLength(255),

                            TextInput::make('slug')
                                ->required()
                                ->maxLength(255),

                            FileUpload::make('image')
                                ->image()
                                ->directory('categories'),

                            Select::make('parent_id')
                                ->label('Parent Category')
                                ->options(Category::formattedList())
                                ->searchable()
                                ->placeholder('Select Parent Category'),

                            FileUpload::make('icon')
                                ->image()
                                ->directory('category-icons'),

                            TextInput::make('heading'),

                            TextInput::make('sub_heading'),

                            Textarea::make('short_description')
                                ->rows(3),

                            RichEditor::make('description')
                                ->columnSpanFull(),

                            Toggle::make('status')
                                ->label('Active')
                                ->default(true),
							Select::make('markup_type')
								->label('Markup Type')
								->options([
									'percent' => 'Percentage (%)',
									'fixed' => 'Fixed Amount',
								]),

                            TextInput::make('markup_value')
								->label('Markup Value')
								->numeric(),

                            Toggle::make('priority_enabled')
                                ->label('Priority Service Enabled')
                                ->default(true),

                            TextInput::make('priority_max_qty')
                                ->label('Priority Max Qty')
                                ->numeric()
                                ->default(10),

                            TextInput::make('priority_group_name')
                                ->label('Priority Group Name')
                                ->maxLength(100),


                            /* ================= TAGS ================= */

                         Select::make('tags')
							->label('Tags')
							->multiple()
							->searchable()
							->preload()
							->reactive() // important
							->relationship(
								name: 'tags',
								titleAttribute: 'name',
								modifyQueryUsing: fn ($query) => $query->where('is_active', true)
							),

						Radio::make('apply_tags_to')
							->label('Apply Tags To')
							->options([
								'all' => 'All products in this category',
								'selected' => 'Only selected products',
							])
							->default('all')
							->reactive()
							->visible(fn ($get) => !empty($get('tags'))) // show only if tags selected
							->dehydrated(),

						MultiSelect::make('selected_products')
    ->label('Select Products')
    ->options(function ($record) {

        if (!$record) {
            return [];
        }

        // Check direct products
        $products = $record->products()->pluck('name', 'id');

        if ($products->isNotEmpty()) {
            return $products->toArray();
        }

        // If no direct products â†’ get child category products
        $childCategoryIds = \App\Models\Category::where('parent_id', $record->id)
            ->pluck('id');

        return \App\Models\Product::whereIn('category_id', $childCategoryIds)
            ->pluck('name', 'id')
            ->toArray();
    })
    ->visible(fn ($get) =>
        !empty($get('tags')) && $get('apply_tags_to') === 'selected'
    )
    ->dehydrated(),

                        ]),

                    /* =================================================
                     * TAB 2: PRICING TABLES
                     * ================================================= */
                    Tab::make('Pricing Tables')
                        ->visible(fn ($record) => $record !== null)
                        ->schema([
                            View::make('filament.categories.price-matrix')
                                ->columnSpanFull(),
                        ]),

                    /* =================================================
                     * TAB 3: NON-FABRIC OPTIONS
                     * ================================================= */
                    Tab::make('Non-Fabric Options')
                        ->schema(function (?Category $record) {

                            if (!$record) {
                                return [
                                    Placeholder::make('info')
                                        ->content('Non-fabric options will be available after category creation.')
                                        ->columnSpanFull(),
                                ];
                            }

                            return [

                                Repeater::make('optionTypes')
                                    ->relationship('optionTypes')
                                    ->label('Option Types')
                                    ->addable(false)
                                    ->deletable(false)
                                    ->reorderable(false)
                                    ->cloneable(false)
                                    ->schema([

                                        TextInput::make('name')
                                            ->disabled(),

                                        Select::make('type')
                                            ->options([
                                                'manual' => 'Manual',
                                                'motor'  => 'Motor',
                                            ])
                                            ->disabled(),

                                        Toggle::make('show_on_product_detail'),

                                        Toggle::make('show_image'),

                                        Toggle::make('can_be_updated'),

                                        Repeater::make('values')
                                            ->relationship('values')
                                            ->label('Option Values')
                                            ->addable(false)
                                            ->deletable(false)
                                            ->reorderable(false)
                                            ->cloneable(false)
                                            ->schema([
                                                TextInput::make('value')->disabled(),
                                                Toggle::make('is_default'),
                                                Toggle::make('show_in_options'),
                                            ])
                                            ->columns(3),
                                    ])
                                    ->columns(2),
                            ];
                        }),

                ]),
        ]);
    }
}
