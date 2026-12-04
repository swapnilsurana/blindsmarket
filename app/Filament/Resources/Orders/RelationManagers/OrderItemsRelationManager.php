<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;

class OrderItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items'; // relationship name from Order model

    public function table(Table $table): Table
    {
        return $table
            ->columns([
             TextColumn::make('product.name')
				->label('Product')
				->searchable()
				->sortable(),

                TextColumn::make('quantity')
                    ->label('Qty'),

                TextColumn::make('price')
                    ->label('Price')
					->money('GBP'),
                //TextColumn::make('custom_attribute')
                  //  ->label('Custom Attributes')
					//->searchable(),

                ViewColumn::make('custom_attribute')
					->label('Custom Attributes')
					->view('admin.orders.custom-attributes-table'),

            ])
            ->filters([
                //
            ])
            ->headerActions([
                //
            ])
            ->actions([
               // Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                //Tables\Actions\DeleteBulkAction::make(),
            ]);
    }
}
