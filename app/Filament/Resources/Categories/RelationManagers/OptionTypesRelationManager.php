<?php

namespace App\Filament\Resources\Categories\RelationManagers;

use App\Models\OptionValue;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class OptionTypesRelationManager extends RelationManager
{
    protected static string $relationship = 'optionTypes';

    protected static ?string $title = 'Option Types';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Option Type')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('type')
                    ->label('Control Type')
                    ->placeholder('-'),

                TextColumn::make('values_count')
                    ->counts('values')
                    ->label('Values'),

                ToggleColumn::make('show_on_product_detail')
                    ->label('Show on Product'),

                ToggleColumn::make('show_image')
                    ->label('Show Image'),

                ToggleColumn::make('can_be_updated')
                    ->label('Updatable'),
            ])
            ->recordActions([
                Action::make('manageValues')
                    ->label('Manage Values')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->fillForm(fn ($record) => [
                        'default_value_id' => $record->values()->where('is_default', true)->value('id'),
                        'visible_value_ids' => $record->values()->where('show_in_options', true)->pluck('id')->all(),
                    ])
                    ->schema([
                        Select::make('default_value_id')
                            ->label('Default Value')
                            ->searchable()
                            ->nullable()
                            ->options(fn ($record) => $record->values()->orderBy('value')->pluck('value', 'id')->all()),

                        Select::make('visible_value_ids')
                            ->label('Values Shown in Options')
                            ->multiple()
                            ->searchable()
                            ->options(fn ($record) => $record->values()->orderBy('value')->pluck('value', 'id')->all()),
                    ])
                    ->action(function ($record, array $data): void {
                        OptionValue::where('option_type_id', $record->id)
                            ->update(['is_default' => false]);

                        if (! empty($data['default_value_id'])) {
                            OptionValue::where('option_type_id', $record->id)
                                ->where('id', $data['default_value_id'])
                                ->update(['is_default' => true]);
                        }

                        $visibleIds = $data['visible_value_ids'] ?? [];
                        OptionValue::where('option_type_id', $record->id)
                            ->update(['show_in_options' => false]);

                        if (! empty($visibleIds)) {
                            OptionValue::where('option_type_id', $record->id)
                                ->whereIn('id', $visibleIds)
                                ->update(['show_in_options' => true]);
                        }

                        Notification::make()
                            ->title('Option values updated')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
