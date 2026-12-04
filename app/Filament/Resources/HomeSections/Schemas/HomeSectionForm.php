<?php

namespace App\Filament\Resources\HomeSections\Schemas;

use App\Models\HomeSection;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Schemas\Schema;

class HomeSectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            /* =======================
               BASIC
            ======================= */
            TextInput::make('title')
                ->required()
                ->maxLength(255),

            Select::make('type')
                ->required()
                ->reactive()
                ->options(self::typeOptions())
                ->disableOptionWhen(
                    fn (string $value, ?HomeSection $record) =>
                        self::isTypeDisabled($value, $record)
                )
                ->helperText('Features: max 2 | Others: only 1 allowed'),

            /* =======================
               FEATURES (MAX 2)
            ======================= */
            Repeater::make('content.items')
                ->label('Feature Items')
                ->visible(fn ($get) => $get('type') === 'features')
                ->schema([
                    TextInput::make('icon')
                        ->placeholder('truck / star / shield')
                        ->required(),
                    TextInput::make('title')->required(),
                    TextInput::make('subtitle'),
                ])
                ->columns(3),

            /* =======================
               CONTENT + IMAGE (ONLY 1)
            ======================= */
            TextInput::make('content.heading')
                ->visible(fn ($get) => $get('type') === 'content')
                ->required(),
			   TextInput::make('content.url')
                ->visible(fn ($get) => $get('type') === 'content')
                ->required(),
            RichEditor::make('content.text')
                ->label('Content Text')
                ->visible(fn ($get) => $get('type') === 'content'),

            FileUpload::make('content.image')
                ->directory('homepage')
                ->image()
                ->visible(fn ($get) => $get('type') === 'content'),

         

            TextInput::make('content.cta_button_text')
                ->visible(fn ($get) => $get('type') === 'content')
                ->required(),

            /* =======================
               CTA (ONLY 1)
            ======================= */
            TextInput::make('content.button_text')
                ->visible(fn ($get) => $get('type') === 'cta')
                ->required(),

            TextInput::make('content.button_link')
                ->visible(fn ($get) => $get('type') === 'cta')
                ->required(),
				
			Textarea::make('content.description')
                ->visible(fn ($get) => $get('type') === 'cta')
                ->required(),

            /* =======================
               NEWSLETTER (ONLY 1)
            ======================= */
			TextInput::make('content.heading')
                ->visible(fn ($get) => $get('type') === 'promotion')
                ->required(),
            Textarea::make('content.description')
                ->label('Newsletter Description')
                ->visible(fn ($get) => $get('type') === 'promotion')
                ->required(),

            /* =======================
               COMMON
            ======================= */
            TextInput::make('sort_order')
                ->numeric()
                ->default(0)
                ->required(),

            Toggle::make('is_active')
                ->default(true),
        ]);
    }

    /* =======================
       HELPERS
    ======================= */

    protected static function typeOptions(): array
    {
        return [
            'features'   => 'Feature Icons (max 2)',
            'content'    => 'Text + Image (only 1)',
            'cta'        => 'CTA Banner (only 1)',
            'promotion' => 'Promotion (only 1)',
        ];
    }

    protected static function isTypeDisabled(string $type, ?HomeSection $record): bool
    {
        $query = HomeSection::where('type', $type);

        // IMPORTANT: ignore current record when editing
        if ($record) {
            $query->where('id', '!=', $record->id);
        }

        $count = $query->count();

        return match ($type) {
            'features'   => $count >= 2,
            'content',
            'cta',
            'promotion' => $count >= 1,
            default      => false,
        };
    }
}
