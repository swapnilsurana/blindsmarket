<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->columnSpanFull(),
				TextInput::make('designation')
				 ->label('Heading')
                    ->columnSpanFull(null),
                Textarea::make('message')
                    ->required()
                    ->columnSpanFull(),
				TextInput::make('rating')
                ->label('Rating')
                ->numeric()
                ->minValue(1)
                ->maxValue(5)
                ->default(5),
               
                Toggle::make('approved')
                    ->required(),
            ]);
    }
}
