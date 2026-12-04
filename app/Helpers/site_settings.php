<?php

use App\Models\SiteSetting;
use App\Models\Cart;

if (!function_exists('site_settings')) {
    function site_settings()
    {
        return cache()->rememberForever('site_settings', function () {
            return SiteSetting::first();
        });
    }
}
if (!function_exists('cart_count')) {
    function cart_count(): int
    {
        if (auth()->check()) {
            return (int) Cart::where('user_id', auth()->id())->count();
        }

        return (int) Cart::whereNull('user_id')
            ->where('session_id', session()->getId())
            ->count();
    }
}
