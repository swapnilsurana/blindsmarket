<?php

namespace App\Filament\Resources\Banners\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\Columns\ToggleColumn;

class BannersTable
{
    public static function configure(Table $table): Table
    {
         return $table
        ->recordUrl(null) // 🚫 disables full row click (v4)
        ->columns([
            TextColumn::make('title')
                ->searchable()
                ->sortable(),

            ToggleColumn::make('is_static')
                ->label('Is Static')
                ->sortable(),

            ToggleColumn::make('active')
                ->label('Active')
                ->sortable(),
        ])
         ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
