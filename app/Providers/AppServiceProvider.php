<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Filament\Forms\Components\TextInput;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
		 TextInput::configureUsing(function (TextInput $component) {

			$component->afterStateUpdated(function ($state, callable $set) {
				if (is_numeric($state) && $state < 1) {
					$set($component->getName(), 1);
				}
			});

			$component->extraInputAttributes([
				'min' => 0,
				'oninput' => "if(this.value < 1){this.value = 1}"
			]);

		});
		
    }
}
