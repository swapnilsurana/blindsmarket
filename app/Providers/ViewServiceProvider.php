<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Offer;
use App\Models\HomeSection;
use Illuminate\Support\Facades\Auth;
use App\Models\Order;


class ViewServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
	{
		View::composer('layouts.app', function ($view) {

			$brands = Brand::where('is_active',1)->get();

			$categories = Category::with([
				'children' => function ($query) {
					$query->where('status', 1);
				}
			])
			->where('status', 1)
			->whereNull('parent_id')
			->get();

			$featuredProducts = Product::with('category')
				->where('is_active', 1)
				->take(6)
				->get();

			$featuredOffers = $featuredOffers = Offer::where('is_active', 1)
							->where('starts_at', '<=', now())
							->where('ends_at', '>=', now())
							->take(6)
							->get();

			$homeSections = HomeSection::query()
				->where('is_active', true)
				->orderBy('sort_order')
				->get()
				->groupBy('type');

			/*
			|--------------------------------------------------------------------------
			| Promotion Banner Logic
			|--------------------------------------------------------------------------
			*/

			$showPromotionBanner = false;

			if (!Auth::check()) {
				// Guest user
				$showPromotionBanner = true;
			} else {
				$user = Auth::user();

				$orderCount = Order::where('user_id', $user->id)
					->where('payment_status', 'paid') // optional
					->count();

				if ($orderCount == 0) {
					$showPromotionBanner = true;
				}
			}

			$view->with([
				'navigationBrands' => $brands,
				'navigationCategories' => $categories,
				'navigationProducts' => $featuredProducts,
				'navigationOffers' => $featuredOffers,
				'homeSections' => $homeSections,
				'showPromotionBanner' => $showPromotionBanner, // 👈 IMPORTANT
			]);
		});
	}

}