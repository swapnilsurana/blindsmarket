<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use Filament\Forms;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Forms\Components\FileUpload;
use UnitEnum;

class SiteSettings extends Page implements Forms\Contracts\HasForms
{
    use Forms\Concerns\InteractsWithForms;
    protected static ?string $navigationLabel = 'Site Settings';

    // 👇 THIS IS THE IMPORTANT PART
    protected static string|UnitEnum|null $navigationGroup = 'Settings';
	    protected static ?int $navigationSort = 14;

    /**
     * Holds form state (REQUIRED for Filament Pages)
     */
    public array $data = [];

    public function getView(): string
    {
        return 'filament.pages.site-settings';
    }

    /**
     * Tell Filament where form state lives
     */
    protected function getFormStatePath(): string
    {
        return 'data';
    }

    public function mount(): void
    {
        $settings = SiteSetting::firstOrCreate(['id' => 1]);

        $this->form->fill($settings->toArray());
    }

    protected function getFormSchema(): array
    {
        return [
            Tabs::make('Settings')
                ->columnSpanFull()
                ->tabs([

                    Tab::make('Company')
                        ->schema([
                            Forms\Components\TextInput::make('company_name')
                                ->required(),
							FileUpload::make('company_logo')
								->image()
								->disk('public')
								->directory('settings')
								->visibility('public'),

							FileUpload::make('footer_logo')
								->label('Footer Logo')
								->image()
								->disk('public')
								->directory('settings')
								->visibility('public'),

							FileUpload::make('favicon')
								->label('Favicon')
								->image()
								->disk('public')
								->directory('settings')
								->visibility('public'),

                            Forms\Components\Textarea::make('company_address')
                                ->rows(3),

                            Forms\Components\TextInput::make('contact_phone'),

                            Forms\Components\TextInput::make('contact_email')
                                ->email(),
								
							Forms\Components\TextInput::make('copyright_text')
								->label('Copyright Text')
								->placeholder('© 2026 Your Company. All rights reserved.')
								->maxLength(255),

							

                        ]),

                    Tab::make('Social Media')
                        ->schema([
                            Forms\Components\TextInput::make('facebook_url')->url(),
                            Forms\Components\TextInput::make('instagram_url')->url(),
                            Forms\Components\TextInput::make('twitter_url')->url(),
                            Forms\Components\TextInput::make('linkedin_url')->url(),
                        ]),
					Tab::make('Payment Details')
                        ->schema([
                            Forms\Components\TextInput::make('stripe_key')->label("Stripe Publishable Key"),
                            Forms\Components\TextInput::make('stripe_secret')->label("Stripe Secret Key"),

                        ]),
                ]),
        ];
    }

    public function save(): void
    {
        $settings = SiteSetting::firstOrCreate(['id' => 1]);

        $settings->update($this->form->getState());

        Notification::make()
            ->title('Settings updated successfully')
            ->success()
            ->send();
    }
}
