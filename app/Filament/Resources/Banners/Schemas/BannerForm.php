<?php

namespace App\Filament\Resources\Banners\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use App\Models\Banner;
use Filament\Notifications\Notification;

class BannerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->default(null),
                FileUpload::make('image')
					->image()
					->required(),
                Toggle::make('active')
                    ->required(),
                TextInput::make('url')
                     ->default(null),
            ]);
    }
}
