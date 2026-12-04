<?php

namespace App\Services;

use App\Models\Cart;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        View::composer('*', function ($view) {
            if (! Session::isStarted()) {
                Session::start();
            }

            if (auth()->check()) {
                $cartCount = Cart::where('user_id', auth()->id())
                    ->sum('quantity');
            } else {
                $cartCount = Cart::whereNull('user_id')
                    ->where('session_id', Session::getId())
                    ->sum('quantity');
            }

            $view->with('cartCount', (int) $cartCount);
        });
    }
}
