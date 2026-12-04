<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;

class OrderItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Ordered Blinds & Options';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name')
                    ->label('Blind / Product')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('product.category.name')
                    ->label('Blind Type')
                    ->placeholder('-'),

                TextColumn::make('product.fabric_code')
                    ->label('Fabric Code')
                    ->placeholder('-'),

                TextColumn::make('quantity')
                    ->label('Qty'),

                TextColumn::make('price')
                    ->label('Unit Price')
                    ->money('GBP'),

                TextColumn::make('line_total')
                    ->label('Line Total')
                    ->state(fn ($record) => (float) $record->price * (int) $record->quantity)
                    ->money('GBP'),

                ViewColumn::make('custom_attribute')
                    ->label('Sizes, Room & Options')
                    ->view('admin.orders.custom-attributes-table'),
            ])
            ->filters([])
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}
