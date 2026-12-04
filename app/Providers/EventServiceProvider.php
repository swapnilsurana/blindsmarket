<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
	  public function register(): void
    {
        //
		protected $listen = [
				'Illuminate\Auth\Events\Login' => [
					\App\Listeners\SyncCartAfterLogin::class,
				],
		];
    }
	
}