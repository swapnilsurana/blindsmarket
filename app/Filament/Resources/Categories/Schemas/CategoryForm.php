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
use Filament\Forms\Components\Radio;

use App\Models\Category;
use App\Models\OptionType;
use App\Models\OptionValue;
use App\Models\Product;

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
							->dehydrated(false),

						Select::make('selected_products')
                            ->label('Select Products')
                            ->multiple()
                            ->searchable()
                            ->getSearchResultsUsing(function (string $search, $record) {
                                if (!$record) {
                                    return [];
                                }

                                $categoryIds = Category::where('parent_id', $record->id)
                                    ->pluck('id')
                                    ->push($record->id);

                                return Product::whereIn('category_id', $categoryIds)
                                    ->where('name', 'like', "%{$search}%")
                                    ->limit(50)
                                    ->pluck('name', 'id')
                                    ->toArray();
                            })
                            ->getOptionLabelsUsing(function (array $values): array {
                                return Product::whereIn('id', $values)
                                    ->pluck('name', 'id')
                                    ->toArray();
                            })
                            ->visible(fn ($get) =>
                                !empty($get('tags')) && $get('apply_tags_to') === 'selected'
                            )
                            ->dehydrated(false),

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

                            $optionTypeCount = OptionType::where('category_id', $record->id)->count();
                            $optionValueCount = OptionValue::whereHas('optionType', function ($q) use ($record) {
                                $q->where('category_id', $record->id);
                            })->count();

                            return [
                                Placeholder::make('non_fabric_options_summary')
                                    ->label('Option Types & Values')
                                    ->content("This category has {$optionTypeCount} option type(s) and {$optionValueCount} option value(s). Manage them in the paginated Option Types tab below the form.")
                                    ->columnSpanFull(),
                            ];
                        }),

                ]),
        ]);
    }
}
