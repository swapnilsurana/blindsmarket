<?php

namespace App\Filament\Pages;

use App\Models\PrioritySetting;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

class PriorityServiceSettings extends Page implements Forms\Contracts\HasForms
{
    use Forms\Concerns\InteractsWithForms;

    protected static ?string $navigationLabel = 'Priority Service';
    protected static string|UnitEnum|null $navigationGroup = 'Settings';
    protected static ?int $navigationSort = 15;

    public array $data = [];

    public function getView(): string
    {
        return 'filament.pages.priority-service-settings';
    }

    protected function getFormStatePath(): string
    {
        return 'data';
    }

    public function mount(): void
    {
        $this->form->fill(PrioritySetting::current()->toArray());
    }

    protected function getFormSchema(): array
    {
        return [
            Section::make('Global Priority Service')
                ->description('These settings apply site-wide. Categories and products can still be excluded where needed.')
                ->columns(2)
                ->schema([
                    Forms\Components\Toggle::make('enabled')
                        ->label('Enable Priority Service')
                        ->default(true),
                    Forms\Components\Toggle::make('supplier_priority_enabled')
                        ->label('Send Priority Flag to Supplier')
                        ->default(true),
                    Forms\Components\TextInput::make('fee')
                        ->label('Priority Service Fee')
                        ->prefix('£')
                        ->numeric()
                        ->required()
                        ->default(19.95),
                    Forms\Components\TimePicker::make('cutoff_time')
                        ->label('Daily Cut-Off Time')
                        ->seconds(false)
                        ->required()
                        ->default('11:00'),
                    Forms\Components\Toggle::make('countdown_enabled')
                        ->label('Enable Countdown Timer')
                        ->default(true),
                    Forms\Components\Textarea::make('postcode_exclusions')
                        ->label('Excluded Postcodes')
                        ->helperText('Enter postcode prefixes separated by comma or new line. Example: BT')
                        ->rows(4),
                    Forms\Components\Textarea::make('dispatch_message')
                        ->label('Priority Dispatch Message')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ];
    }

    public function save(): void
    {
        PrioritySetting::current()->update($this->form->getState());

        Notification::make()
            ->title('Priority Service settings updated successfully')
            ->success()
            ->send();
    }
}
