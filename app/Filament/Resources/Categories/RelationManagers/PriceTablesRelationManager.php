<?php

namespace App\Filament\Resources\Categories\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PriceTablesRelationManager extends RelationManager
{
    protected static string $relationship = 'priceTables';

    protected static ?string $title = 'Price Tables';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('price_group')
            ->columns([
                TextColumn::make('price_group')
                    ->label('Band')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('system_type')
                    ->label('System Type')
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('code')
                    ->label('Code')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('width')
                    ->label('Width (mm)')
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('drop')
                    ->label('Drop (mm)')
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('price')
                    ->label('Cost Price')
                    ->money('GBP')
                    ->sortable(),

                ToggleColumn::make('is_active')
                    ->label('Active'),
            ])
            ->filters([
                SelectFilter::make('price_group')
                    ->label('Price Band')
                    ->options(fn () => $this->getOwnerRecord()
                        ->priceTables()
                        ->whereNotNull('price_group')
                        ->distinct()
                        ->orderBy('price_group')
                        ->pluck('price_group', 'price_group')
                        ->all()),
            ]);
    }
}
