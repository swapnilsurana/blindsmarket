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
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')->searchable(),
                TextColumn::make('order_number')->searchable(),
                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->state(function ($record): string {
                        if ($record->customerAddress) {
                            $full = trim("{$record->customerAddress->first_name} {$record->customerAddress->last_name}");
                            if ($full !== '') {
                                return $full;
                            }
                        }

                        return $record->user?->name ?? '-';
                    }),
                TextColumn::make('customerAddress.email')
                    ->label('Email')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('Ordered on')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('grand_total')
                    ->label('Total')
                    ->money('GBP')
                    ->sortable(),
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
                TextColumn::make('decora_status')
                    ->label('Decora XML')
                    ->badge()
                    ->state(fn ($record) => $record->decora_status ?: 'not_tracked')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'acknowledged' => 'Acknowledged',
                        'sent' => 'Sent',
                        'queued' => 'Queued',
                        'retrying' => 'Retrying',
                        'failed' => 'Failed',
                        default => 'Legacy',
                    })
                    ->colors([
                        'success' => fn (string $state): bool => in_array($state, ['sent', 'acknowledged'], true),
                        'warning' => fn (string $state): bool => in_array($state, ['queued', 'retrying'], true),
                        'danger' => 'failed',
                        'gray' => 'not_tracked',
                    ]),
                TextColumn::make('decora_order_no')
                    ->label('Decora Order #')
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('stripe_payment_id')
                    ->searchable()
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
