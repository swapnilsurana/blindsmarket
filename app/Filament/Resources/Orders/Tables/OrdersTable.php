<?php

namespace App\Filament\Resources\Orders\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrdersTable
{
   public static function configure(Table $table): Table
{
    return $table
        ->defaultSort('created_at', 'desc') // âœ… latest orders first
        ->columns([
            TextColumn::make('id')->searchable(),
            TextColumn::make('order_number')->searchable(),
            TextColumn::make('created_at')
                ->label('Ordered on'),
            TextColumn::make('subtotal')->numeric()->sortable(),
            TextColumn::make('total')->numeric()->sortable(),
            TextColumn::make('grand_total')->numeric()->sortable(),
            TextColumn::make('priority_service')
                ->label('Priority')
                ->badge()
                ->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No')
                ->colors([
                    'success' => true,
                    'gray' => false,
                ]),
            TextColumn::make('payment_status')
                ->badge()
                ->colors([
                    'success' => 'paid',
                    'danger' => 'failed',
                    'warning' => 'pending',
                ]),
            TextColumn::make('payment_method')->searchable(),
            TextColumn::make('stripe_payment_id')->searchable(),
            TextColumn::make('created_at')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ])
        ->filters([])
        ->recordActions([
            ViewAction::make(),
            EditAction::make(),
        ])
        ->toolbarActions([
            BulkActionGroup::make([
                DeleteBulkAction::make(),
            ]),
        ]);
}
}
