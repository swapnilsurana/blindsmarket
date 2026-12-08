<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\FileUpload;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Material;
use App\Models\Tag;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3) // âœ… THIS is how we get 3 columns
            ->components([

                /* -----------------------------
                 | BASIC DETAILS
                 |----------------------------- */
                Select::make('brand_id')
                    ->label('Brand')
                    ->options(Brand::all()->pluck('name', 'id'))
                    ->searchable()
                    ->columnSpan(1),

                Select::make('category_id')
                    ->label('Category')
                    ->options(Category::all()->pluck('name', 'id'))
                    ->searchable()
                    ->columnSpan(1),

                TextInput::make('name')
                    ->required()
                    ->columnSpan(1),

                TextInput::make('slug')
                    ->default(null)
                    ->columnSpan(1),

                Textarea::make('short_description')
                    ->default(null)
                    ->columnSpanFull(),

                Textarea::make('description')
                    ->default(null)
                    ->columnSpanFull(),

                /* -----------------------------
                 | PRICING & FABRIC DETAILS
                 | (AUTO 3 COLUMNS)
                 |----------------------------- */
                TextInput::make('price_group'),
                TextInput::make('blind_type_code')
                    ->label('Blind Type Code (Decora)'),
                TextInput::make('sku')->label('SKU'),
                Select::make('color_id')
                    ->label('Color')
                    ->options(Color::all()->pluck('name', 'id'))
                    ->searchable(),

                TextInput::make('fabric_code')
                    ->label('Fabric Code (Decora)'),
                Select::make('material_id')
                    ->label('Material')
                    ->options(Material::all()->pluck('name', 'id'))
                    ->searchable(),
                TextInput::make('fabric_width'),

                TextInput::make('vertical_repeat'),
                TextInput::make('horizontal_repeat'),
                TextInput::make('stitch_style'),

                TextInput::make('type'),
                TextInput::make('slat_size'),
                TextInput::make('headrail_bottom_bar'),

                TextInput::make('cord_ladder'),
                TextInput::make('head_rail_size'),
                TextInput::make('bottom_rail_size'),

                TextInput::make('minimum_width'),
                TextInput::make('maximum_width'),
                TextInput::make('minimum_drop'),

                TextInput::make('maximum_drop'),
                TextInput::make('raise_control'),
                TextInput::make('tilt_control'),

                TextInput::make('tilt_option'),
                TextInput::make('child_safety'),
                TextInput::make('easy_wipe'),

                TextInput::make('fire_resistant'),
                TextInput::make('tilt_and_lift'),
                TextInput::make('recommended_tapes'),

                TextInput::make('ladder_size'),
                TextInput::make('valance_shape'),
                TextInput::make('cord_condensed_colour'),

                TextInput::make('no_of_colours'),
                TextInput::make('light_filtration'),
                TextInput::make('applications'),

                TextInput::make('fabric_weight'),
                TextInput::make('fabric_thickness'),
                TextInput::make('vertical_width'),

                TextInput::make('roll_width'),
                TextInput::make('roller_roll_length'),
                TextInput::make('vertical_roll_length'),

                TextInput::make('roll_direction'),

                TextInput::make('fabric_properties')
                    ->columnSpanFull(), // ðŸ‘ˆ wide field

                TextInput::make('minimum_no_of_join_by_drop'),
                TextInput::make('minimum_no_of_join_by_width'),
                TextInput::make('maximum_no_of_join_by_width'),

                TextInput::make('maximum_no_of_join_by_drop'),
                TextInput::make('available_as'),
                TextInput::make('roller_tube'),

                TextInput::make('roller_tube_size'),
                TextInput::make('allergy_friendy'),
                TextInput::make('uv_resistant'),

                TextInput::make('low_voc'),
                TextInput::make('recyclable'),
                TextInput::make('best_for'),

                TextInput::make('fabric_width_in_mt'),
                TextInput::make('sustainibility'),
                TextInput::make('light_characterstics'),

                TextInput::make('moist_envoirnment'),
                TextInput::make('cleaning_maintence'),
                TextInput::make('fabric_handle'),

                /* -----------------------------
                 | IMAGES
                 |----------------------------- */
                FileUpload::make('primary_image')
                    ->label('Primary Image')
                    ->image()
                    ->disk('public')
                    ->directory('products')
                    ->preserveFilenames(),

                FileUpload::make('secondary_image')
                    ->label('Secondary Image')
                    ->image()
                    ->disk('public')
                    ->directory('products')
                    ->preserveFilenames(),

                FileUpload::make('secondary_image_2')
                    ->label('Other Image')
                    ->image()
                    ->disk('public')
                    ->directory('products')
                    ->preserveFilenames(),

                /* -----------------------------
                 | SPECIFICATION PDF
                 |----------------------------- */
                FileUpload::make('specification_file')
                    ->label('Specification File (PDF)')
                    ->disk('public')
                    ->directory('products')
                    ->acceptedFileTypes(['application/pdf'])
                    ->enableDownload()
                    ->enableOpen(),
					
				Toggle::make('use_custom_markup')
    ->label('Custom Markup')
    ->reactive(),

TextInput::make('final_price')
    ->label('Final Price')
    ->disabled()
    ->dehydrated(false),

Select::make('markup_type')
    ->options([
        'percent' => 'Percentage (%)',
        'fixed' => 'Fixed Amount',
    ])
    ->visible(fn ($get) => $get('use_custom_markup')),

TextInput::make('markup_value')
    ->numeric()
    ->visible(fn ($get) => $get('use_custom_markup')),

                Toggle::make('priority_override')
                    ->label('Override Priority Settings')
                    ->reactive(),

                Toggle::make('priority_enabled')
                    ->label('Priority Service Enabled')
                    ->default(true)
                    ->visible(fn ($get) => $get('priority_override')),

                TextInput::make('priority_max_qty')
                    ->label('Priority Max Qty')
                    ->numeric()
                    ->visible(fn ($get) => $get('priority_override')),
			
                /* -----------------------------
                 | STATUS
                 |----------------------------- */
                Toggle::make('is_fabric'),
                Toggle::make('is_active')->required(),

            ]);
    }
}
