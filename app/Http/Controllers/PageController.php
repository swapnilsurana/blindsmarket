<?php

namespace App\Http\Controllers;
use DB;
use Illuminate\Http\Request;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Pattern;
use App\Models\Banner;
use App\Models\Testimonial;
use App\Models\Color;
use App\Models\RoomType;
use App\Models\OptionType;
use App\Models\Cart;
use App\Models\PriceTable;
use App\Models\Material;
use App\Models\OptionValue;
use App\Models\Page;
use App\Models\HomeSection;
use App\Models\Offer;
use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderEmailContextService;

class PageController extends Controller
{
    /**
     * Display the home page.
     *
     * @return \Illuminate\View\View
     */
    public function home()
    {
        $brands = Brand::where('is_active',1)->get();
		$order = [
			'Roller Blinds',
			'Vertical Blinds',
			'Skyroof Blinds',
			'Aluminum Venetian Blinds',
			'Real Wooden Venetian Blinds',
			'Fauxwood Venetian Blinds',
			'Day and Night Blinds',
			'Roman Blinds',
			'Pleated/Cellular Blinds'
		];

		$categories =Category::whereIn('name', $order)
		->where('status',1)
			->orderByRaw("FIELD(name, '".implode("','", $order)."')")
			->get();
       // $categories = Category::with('children')->where('status',1)->whereNull('parent_id')->take(6)->get();
        $products = Product::with('category')->where('is_active', 1)->take(10)->get();
        $static_banners = Banner::where('active', 1)->where('is_static',1)->take(2)->get();
        $dynamic_banners = Banner::where('active', 1)->where('is_static',0)->get();
        $testimonial = Testimonial::where('approved', 1)->get();
        $colors = Color::where('is_active',1)->get(); 
        $room_types = RoomType::where('is_active', 1)->get();
		$homeSections = HomeSection::query()
			->where('is_active', true)
			->orderBy('sort_order')
			->get()
			->groupBy('type');

        
        return view('pages.home', compact('brands', 'categories', 'products','dynamic_banners','static_banners','testimonial','colors','room_types','homeSections'));
    }

    /**
     * Display the products page.
     *
     * @return \Illuminate\View\View
     */
    public function products(Request $request)
    {
        $query = Product::with(['brand', 'category', 'primaryImage', 'reviews','variants','color'])
            ->where('products.is_active', 1)
			->whereHas('category', function ($q) {
				$q->where('status', 1);
			});

		$single_cat = '';
		$colors =	Color::where('is_active', 1)
				->withCount(['products' => function ($q) {
					$q->where('is_active', 1);
				}])
				->orderByDesc('products_count')
				->get(); 
		$materials = DB::query()
			->select('fabric')
			->fromSub(function ($q) {

        $q->selectRaw("'PVC' as fabric")
          ->from('materials')
          ->whereRaw('LOWER(name) LIKE ?', ['%pvc%'])

          ->unionAll(
              DB::table('materials')
                ->selectRaw("'Cotton' as fabric")
                ->whereRaw('LOWER(name) LIKE ?', ['%cotton%'])
          )

          ->unionAll(
              DB::table('materials')
                ->selectRaw("'Linen' as fabric")
                ->whereRaw('LOWER(name) LIKE ?', ['%linen%'])
          )

          ->unionAll(
              DB::table('materials')
                ->selectRaw("'Vinyl' as fabric")
                ->whereRaw('LOWER(name) LIKE ?', ['%vinyl%'])
          )

          ->unionAll(
              DB::table('materials')
                ->selectRaw("'Polyester' as fabric")
                ->whereRaw('LOWER(name) LIKE ?', ['%polyester%'])
          )

          ->unionAll(
              DB::table('materials')
                ->selectRaw("'Fiberglass' as fabric")
                ->whereRaw("LOWER(name) REGEXP 'fiberglass|fibreglass|\\\\bfg\\\\b'")
          )

          ->unionAll(
              DB::table('materials')
                ->selectRaw("'Recycled' as fabric")
                ->whereRaw('LOWER(name) LIKE ?', ['%recycled%'])
          );

		}, 't')
		->distinct()
		->orderBy('fabric')
		->pluck('fabric');
		$slat_sizes = Product::whereNotNull('slat_size')
						->where('slat_size', '!=', '')
						->distinct()
						->pluck('slat_size');
		$properties = Product::pluck('fabric_properties') // get column from all rows
			->flatMap(function ($value) {
				return explode(',', $value);
			})
			->map(fn ($v) => trim($v))
			->filter()
			->unique()
			->values()
			->toArray();
			$allProductsCount = Product::where('is_active', 1)
								->whereHas('category', function ($q) {
									$q->where('status', 1);
								})
								->count();

        // Filter by category
        if ($request->filled('category_id')) {
			$categoryIds = [];

			// Get category using slug
		
			$single_cat = Category::with('childrenRecursive', 'tags', 'parent')
        ->where('slug', $request->category_slug ?? $request->category_id)
        ->first();

		if ($single_cat) {

			// 🔹 If category has parent, use parent's image
			if ($single_cat->parent) {
				$single_cat->category_image = $single_cat->parent->image;
			} else {
				$single_cat->category_image = $single_cat->image;
			}

			// Get all children
			$categoryIds = $single_cat->getAllChildrenIds()->toArray();

			// Include parent
			array_unshift($categoryIds, $single_cat->id);

			// Apply filter on products query
			$query->whereIn('category_id', $categoryIds);
		}

			// Now it's always safe—no undefined variable
			$productIds = Product::where('is_active',1)
				->whereIn('category_id', $categoryIds)
				->whereHas('category', function ($q) {
					$q->where('status', 1);
				})
				->pluck('id');

			// Get colors used by products of this category
			$colors = Color::whereHas('products', function ($q) use ($productIds) {
				$q->whereIn('products.id', $productIds);
			})->withCount(['products' => function ($q) {
					$q->where('is_active', 1);
				}])
				->orderByDesc('products_count')
				->get();
			$materials = DB::query()
			->select('fabric')
			->fromSub(function ($q) use ($productIds) {

				$base = function ($sub) use ($productIds) {
					$sub->from('materials')
						->whereExists(function ($q2) use ($productIds) {
							$q2->select(DB::raw(1))
							   ->from('products')
							   ->whereColumn('products.material_id', 'materials.id')
							   ->whereIn('products.id', $productIds);
						});
				};

				// PVC
				$q->selectRaw("'PVC' as fabric")
				  ->tap($base)
				  ->whereRaw('LOWER(name) LIKE ?', ['%pvc%'])

				// Cotton
				->unionAll(
					DB::table('materials')
						->selectRaw("'Cotton' as fabric")
						->tap($base)
						->whereRaw('LOWER(name) LIKE ?', ['%cotton%'])
				)

				// Linen
				->unionAll(
					DB::table('materials')
						->selectRaw("'Linen' as fabric")
						->tap($base)
						->whereRaw('LOWER(name) LIKE ?', ['%linen%'])
				)

				// Vinyl
				->unionAll(
					DB::table('materials')
						->selectRaw("'Vinyl' as fabric")
						->tap($base)
						->whereRaw('LOWER(name) LIKE ?', ['%vinyl%'])
				)

				// Polyester
				->unionAll(
					DB::table('materials')
						->selectRaw("'Polyester' as fabric")
						->tap($base)
						->whereRaw('LOWER(name) LIKE ?', ['%polyester%'])
				)

				// Fiberglass / FG
				->unionAll(
					DB::table('materials')
						->selectRaw("'Fiberglass' as fabric")
						->tap($base)
						->whereRaw("LOWER(name) REGEXP 'fiberglass|fibreglass|\\bfg\\b'")
				)

				// Recycled
				->unionAll(
					DB::table('materials')
						->selectRaw("'Recycled' as fabric")
						->tap($base)
						->whereRaw('LOWER(name) LIKE ?', ['%recycled%'])
				);

			}, 't')
			->distinct()
			->orderBy('fabric')
			->pluck('fabric');
			$slat_sizes = Product::whereIn('id', $productIds)
							->whereNotNull('slat_size')
							->where('slat_size', '!=', '')
							->distinct()
							->pluck('slat_size');

			$properties = Product::whereIn('id', $productIds)
						->pluck('fabric_properties')
						->flatMap(function ($value) {
							return explode(',', $value);
						})
						->map(fn ($v) => trim($v))
						->filter()
						->unique()
						->values()
						->toArray();
			$allProductsCount = Product::where('is_active', 1)
							->whereIn('category_id', $categoryIds)

								->whereHas('category', function ($q) {
									$q->where('status', 1);
								})
								->count();

        }
		$brand = [];
        // Filter by brand
        if ($request->filled('brand')) {
            
			$single_cat = Brand::where('name', $request->brand)->first();
			$brand = Brand::where('slug', $request->brand)->first();
			$query->where('brand_id', $brand->id);
			// 2. Get product IDs belonging to selected brand + category
			$productIds = Product::where('is_active',1)->where('brand_id', $brand->id)->whereHas('category', function ($q) {
									$q->where('status', 1);
								})
							->pluck('id');
			$allProductsCount = Product::where('is_active', 1)
								->where('brand_id', $brand->id)->whereHas('category', function ($q) {
									$q->where('status', 1);
								})
								->count();

			// 3. Colors based on products (brand + category)
			$colors = Color::whereHas('products', function($q) use ($productIds) {
							$q->whereIn('products.id', $productIds);
						})
						->withCount(['products' => function ($q) {
					$q->where('is_active', 1);
				}])
				->orderByDesc('products_count')
				->get();

			// 4. Materials based on products (brand + category)
			$materials = DB::query()
			->select('fabric')
			->fromSub(function ($q) use ($productIds) {

				$base = function ($sub) use ($productIds) {
					$sub->from('materials')
						->whereExists(function ($q2) use ($productIds) {
							$q2->select(DB::raw(1))
							   ->from('products')
							   ->whereColumn('products.material_id', 'materials.id')
							   ->whereIn('products.id', $productIds);
						});
				};

				// PVC
				$q->selectRaw("'PVC' as fabric")
				  ->tap($base)
				  ->whereRaw('LOWER(name) LIKE ?', ['%pvc%'])

				// Cotton
				->unionAll(
					DB::table('materials')
						->selectRaw("'Cotton' as fabric")
						->tap($base)
						->whereRaw('LOWER(name) LIKE ?', ['%cotton%'])
				)

				// Linen
				->unionAll(
					DB::table('materials')
						->selectRaw("'Linen' as fabric")
						->tap($base)
						->whereRaw('LOWER(name) LIKE ?', ['%linen%'])
				)

				// Vinyl
				->unionAll(
					DB::table('materials')
						->selectRaw("'Vinyl' as fabric")
						->tap($base)
						->whereRaw('LOWER(name) LIKE ?', ['%vinyl%'])
				)

				// Polyester
				->unionAll(
					DB::table('materials')
						->selectRaw("'Polyester' as fabric")
						->tap($base)
						->whereRaw('LOWER(name) LIKE ?', ['%polyester%'])
				)

				// Fiberglass / FG
				->unionAll(
					DB::table('materials')
						->selectRaw("'Fiberglass' as fabric")
						->tap($base)
						->whereRaw("LOWER(name) REGEXP 'fiberglass|fibreglass|\\bfg\\b'")
				)

				// Recycled
				->unionAll(
					DB::table('materials')
						->selectRaw("'Recycled' as fabric")
						->tap($base)
						->whereRaw('LOWER(name) LIKE ?', ['%recycled%'])
				);

			}, 't')
			->distinct()
			->orderBy('fabric')
			->pluck('fabric');


			// 5. Slat sizes based on products (brand + category)
			$slat_sizes = Product::whereIn('id', $productIds)
							->whereNotNull('slat_size')
							->where('slat_size', '!=', '')->whereHas('category', function ($q) {
									$q->where('status', 1);
								})
							->distinct()
							->pluck('slat_size');

			// 6. Fabric properties based on products (brand + category)
			$properties = Product::whereIn('id', $productIds)->whereHas('category', function ($q) {
									$q->where('status', 1);
								})
							->pluck('fabric_properties')
							->flatMap(fn($value) => explode(',', $value))
							->map(fn($v) => trim($v))
							->filter()
							->unique()
							->values()
							->toArray();
							$type="brand";
        }

        // Search by name
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
			$allProductsCount = Product::where('is_active', 1)
			->where('name', 'like', '%' . $request->search . '%')->whereHas('category', function ($q) {
				$q->where('status', 1);
			})
			->count();
			
        }
        // Search by name
       if ($request->filled('type')) {

    $type = trim($request->type);

    $typeCategories = [
        'Kitchen' => [19,20,21,22,23,24,25,26,27,28,29,30,31,32,33,34,35],

        'Bathroom' => [19,20,21,22,23,24,25,26,27,28,29,30,31,32,33,34,35,50,52],

        'Bedroom' => [50,52,18,39,40,43,44],

        'Living Room' => [19,20,21,22,23,24,25,26,27,28,29,30,31,32,33,34,35,50,52,18,39,40,43,44,36,37,38,41,42],

        'Office' => [19,20,21,22,23,24,25,26,27,28,29,30,31,32,33,34,35,50,52,18,39,40],
    ];

    $categories = $typeCategories[$type] ?? [];

    if (!empty($categories)) {

       $query->whereIn('category_id', $categories);
       $single_cat = RoomType::where('name', $request->type)
            ->where('is_active', 1)
            ->first();			$single_cat->category_image = $single_cat->image;

            if($single_cat){
                $single_cat->name = $single_cat->name . ' Blinds';
            }
        $allProductsCount = Product::where('is_active', 1)
            ->whereIn('category_id', $categories)
            ->whereHas('category', function ($q) {
                $q->where('status', 1);
            })
            ->count();
    }
}
        if ($request->filled('color')) {
			$query->whereHas('color', function ($q) use ($request) {
				$q->whereRaw('LOWER(name) = ?', [strtolower($request->color)]);
			});			$single_cat = Banner::where('url', 'LIKE', '%' . $request->color . '%')->first();						$single_cat->name = $request->color.' Blinds';				$single_cat->category_image = $single_cat->image;				$single_cat->description = '<b>Feminine Glamour</b><br/>Whether bold or understated, this perfectly pretty palette invites both comfort and creativity into your home';			$allProductsCount = Product::where('is_active', 1)
							->whereHas('color', function ($q)use ($request) {
								$q->whereRaw('LOWER(name) = ?', [strtolower($request->color)]);
							})->whereHas('category', function ($q) {
			$q->where('status', 1);
			})
								->count();
			
		}
       if ($request->filled('material')) {

			$material = strtolower($request->material);

			$query->whereHas('material', function ($q) use ($material) { 
				$q->whereRaw('LOWER(name) LIKE ?', ["%{$material}%"]);
			});
			$allProductsCount = Product::where('is_active', 1)
								->whereHas('material', function ($q) use ($material) { 
									$q->whereRaw('LOWER(name) LIKE ?', ["%{$material}%"]);
								})->whereHas('category', function ($q) {
				$q->where('status', 1);
			})
								->count();
		}
		if ($request->filled('q')) {
             $query->where(function ($q) use ($request) {
					$q->where('name', 'like', '%' . $request->q . '%')
					  ->orWhere('blind_type_code', $request->q)
					  ->orWhere('fabric_code', $request->q);
				});
			$allProductsCount = Product::where('is_active', 1)
								->where(function ($q) use ($request) {
									$q->where('name', 'like', '%' . $request->q . '%')
									  ->orWhere('blind_type_code', $request->q)
									  ->orWhere('fabric_code', $request->q);
								})->whereHas('category', function ($q) {
				$q->where('status', 1);
			})
								->count();
        }

        // Get products with pagination
		$query->where('products.is_active', 1);
	$sort = $request->get('sort');

if (in_array($sort, ['price_low_high', 'price_high_low'])) {

    $query->addSelect([
        'base_price' => PriceTable::selectRaw('MIN(price)')
            ->whereColumn('price_tables.category_id', 'products.category_id')
            ->whereColumn('price_tables.price_group', 'products.price_group')
    ]);

    if ($sort == 'price_low_high') {
        $query->orderBy('base_price', 'asc');
    } else {
        $query->orderBy('base_price', 'desc');
    }

} elseif ($sort == 'name_a_z') {
    $query->orderBy('products.name', 'asc');

} elseif ($sort == 'name_z_a') {
    $query->orderBy('products.name', 'desc');

} else {
    $query->orderBy('products.id');
}
        $products = $query->paginate(96)->withQueryString();
		 // Append price start_from for each product
		  $applyMarkup = function ($base, $item) {

            $type = null;
            $value = 0;

            // Product priority
            if ($item->use_custom_markup) {
                $type  = $item->markup_type;
                $value = $item->markup_value ?? 0;
            }
            // Category fallback
            elseif ($item->category) {
                $type  = $item->category->markup_type;
                $value = $item->category->markup_value ?? 0;
            }

            if ($type === 'percent') {
                return $base + ($base * $value / 100);
            }

            if ($type === 'fixed') {
                return $base + $value;
            }

            return $base;
        };
		   $pairs = $products->map(function ($p) {
            return [
                'category_id' => $p->category_id,
                'price_group' => $p->price_group
            ];
        })->unique();
			$priceMap = PriceTable::select(
                'category_id',
                'price_group',
                DB::raw('MIN(price) as price')
            )
            ->whereIn('category_id', $pairs->pluck('category_id'))
            ->whereIn('price_group', $pairs->pluck('price_group'))
            ->groupBy('category_id', 'price_group')
            ->get()
            ->keyBy(fn($r) => $r->category_id . '-' . $r->price_group);

        /* --------------------------------------------------
         | APPLY PRICES
         -------------------------------------------------- */

        foreach ($products as $product) {

            $key = $product->category_id . '-' . $product->price_group;

            $base = $priceMap[$key]->price ?? 0;

            $withMarkup = $applyMarkup($base, $product);

            $product->start_from = $withMarkup > 0
                ? CartService::addVat((float) $withMarkup)
                : 0;
        }
	/* 	foreach ($products as $product) {
			if ($product->category_id && $product->price_group) {
				$minPrice = PriceTable::where('category_id', $product->category_id)
					->where('price_group', $product->price_group)
					->orderBy('price', 'asc')
					->value('price');

				$product->start_from = $minPrice ?? 0; // assign fallback
			} else {
				$product->start_from = 0;
			}
		} */

        // Get categories and brands for filters
        $categories = Category::where('status', 1)
						->whereNull('parent_id')
						->where('status',1)
						->with([
							'childrenRecursive' => fn ($q) => $q->where('status', 1)
						])
						->get();
        $patterns = Pattern::get();
        $brands = Brand::where('is_active',1)->get(); 
		$categories = Category::whereNull('parent_id')
					->where('status', 1)
					->with([
						'children' => fn ($q) => $q->where('status', 1),
						'children.children' => fn ($q) => $q->where('status', 1),
						'products' => fn ($q) => $q->where('is_active', 1),
						'children.products' => fn ($q) => $q->where('is_active', 1),
					])
					->get();
		$categoryIds = $categories
				->flatMap(function ($category) {
					return collect([$category->id])
						->merge($category->children->pluck('id'))
						->merge(
							$category->children->flatMap(fn ($child) => $child->children->pluck('id'))
						);
				})
				->unique()
				->values();

		// total number of products in the system
		$total_products = Product::where('is_active', 1)
								->whereHas('category', function ($q) {
									$q->where('status', 1);
								})
								->count();
		if ($request->ajax()) {
			return view('pages.product.product-list', compact('products'))->render();
		}

        return view('pages.products', compact('products', 'categories','brand', 'brands','single_cat','patterns','total_products','allProductsCount','categories','colors','materials','slat_sizes','properties'));
    }

    /**
     * Display the about page.
     *
     * @return \Illuminate\View\View
     */
    public function category(Request $request, $id)
    {
		  // Fetch all subcategories of the current category
		//$sub_categories = Category::where('parent_id', $id)->get();

		// Fetch current category details
		$category_detail = Category::where('status',1)->where('slug',$id)->first();
		$parent = Category::where('status',1)->where('slug', $id)->first();

		$sub_categories = Category::where('status',1)->where('parent_id', $parent->id)->get();

		// ✅ If there are subcategories, show the subcategory page
		if ($sub_categories->count() > 0) {
			return view('pages.category', compact('category_detail', 'sub_categories'));
		}

		// 🚀 If there are no subcategories, redirect to product list with query string
		return redirect()->route('products', ['category_id' => $id]);
    }
	
    public function about()
    {
        return view('pages.about');
    }

    /**
     * Display the contact page.
     *
     * @return \Illuminate\View\View
     */
    public function contact()
    {
        return view('pages.contact');
    }
    public function howtofit()
    {
        return view('pages.howtofit');
    }
    public function measuring()
    {
        return view('pages.measuring');
    }

    /**
     * Display the cart page.
     *
     * @return \Illuminate\View\View
     */
    public function cart()
    {
        return view('pages.cart');
    }

    /**
     * Display the checkout page.
     *
     * @return \Illuminate\View\View
     */
   


    /**
     * Display the wishlist page.
     *
     * @return \Illuminate\View\View
     */
    public function wishlist()
    {
        return view('pages.wishlist');
    }

    /**
     * Display the track order page and resolve an order when order_number + email match.
     *
     * @return \Illuminate\View\View
     */
    public function track(Request $request)
    {
        $trackedOrder = null;
        $trackError = null;

        $orderInput = trim((string) $request->input('order_number', ''));
        $emailInput = strtolower(trim((string) $request->input('email', '')));

        if ($orderInput !== '' || $emailInput !== '') {
            if ($orderInput === '' || $emailInput === '') {
                $trackError = 'Please enter both your order number and the email address used at checkout.';
            } else {
                $normalizedNumeric = preg_replace('/^ORD-/i', '', $orderInput);

                $order = Order::with(['items.product.category', 'customerAddress', 'user', 'decoraAcknowledgements'])
                    ->where(function ($query) use ($orderInput, $normalizedNumeric) {
                        $query->where('order_number', $orderInput);
                        if ($normalizedNumeric !== '' && ctype_digit($normalizedNumeric)) {
                            $query->orWhere('id', (int) $normalizedNumeric);
                        }
                    })
                    ->first();

                $matchesEmail = $order && (
                    strtolower(trim((string) ($order->customerAddress?->email ?? ''))) === $emailInput
                    || strtolower(trim((string) ($order->user?->email ?? ''))) === $emailInput
                );

                if ($matchesEmail) {
                    $trackedOrder = $order;
                } else {
                    $trackError = 'We could not find an order matching that order number and email address.';
                }
            }
        }

        return view('pages.track', [
            'trackedOrder' => $trackedOrder,
            'trackError' => $trackError,
            'prefillOrderNumber' => $orderInput,
            'prefillEmail' => $request->input('email', ''),
            'humanStatus' => $trackedOrder ? OrderEmailContextService::humanOrderStatus($trackedOrder) : null,
        ]);
    }

    /**
     * Display an order tracking view from a signed email link.
     *
     * @return \Illuminate\View\View
     */
    public function trackOrder(Order $order)
    {
        $order->loadMissing(['items.product.category', 'customerAddress', 'user', 'decoraAcknowledgements']);

        return view('pages.track', [
            'trackedOrder' => $order,
            'trackError' => null,
            'prefillOrderNumber' => $order->order_number,
            'prefillEmail' => $order->customerAddress?->email ?? $order->user?->email ?? '',
            'humanStatus' => OrderEmailContextService::humanOrderStatus($order),
        ]);
    }

    /**
     * Display the brand detail page.
     *
     * @return \Illuminate\View\View
     */
    public function brand_detail()
    {
        return view('pages.brand_detail');
    }

    /**
     * Display the careers page.
     *
     * @return \Illuminate\View\View
     */
    public function careers()
    {
        return view('pages.careers');
    }

    /**
     * Display the offer page.
     *
     * @return \Illuminate\View\View
     */
    public function offer()
    {
        return view('pages.offer');
    }

    /**
     * Display the privacy policy page.
     *
     * @return \Illuminate\View\View
     */
    public function privacy_policy()
    {
        return view('pages.privacy-policy');
    }

    /**
     * Display the product list page.
     *
     * @return \Illuminate\View\View
     */
    public function product_list()
    {
        return view('pages.product-list');
    }

    /**
     * Display the product detail page.
     *
     * @return \Illuminate\View\View
     */
    public function product_detial(Request $request, $id = null)
{
    if ($id) {

        /* --------------------------------------------------
         | LOAD PRODUCT
         -------------------------------------------------- */

        $product = Product::with([
            'brand',
            'category',
            'images',
            'reviews.user',
            'variants'
        ])
        ->where('is_active', 1)
        ->where('slug', $id)
        ->firstOrFail();


        /* --------------------------------------------------
         | LOAD RELATED PRODUCTS
         -------------------------------------------------- */

        $relatedProducts = Product::with([
                'brand',
                'category',
                'primaryImage',
                'reviews'
            ])
            ->where('is_active', 1)
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->take(12)
            ->get();


        /* --------------------------------------------------
         | COLLECT ALL PRODUCTS FOR PRICE CACHE
         -------------------------------------------------- */

        $allProducts = collect([$product])->merge($relatedProducts);

        $pairs = $allProducts->map(function ($p) {
            return [
                'category_id' => $p->category_id,
                'price_group' => $p->price_group
            ];
        })->unique();

        $priceMap = PriceTable::select(
                'category_id',
                'price_group',
                DB::raw('MIN(price) as price')
            )
            ->whereIn('category_id', $pairs->pluck('category_id'))
            ->whereIn('price_group', $pairs->pluck('price_group'))
            ->groupBy('category_id', 'price_group')
            ->get()
            ->keyBy(fn($r) => $r->category_id . '-' . $r->price_group);


        /* --------------------------------------------------
         | MARKUP LOGIC (Product > Category)
         -------------------------------------------------- */

        $applyMarkup = function ($base, $item) {

            $type = null;
            $value = 0;

            // Product priority
            if ($item->use_custom_markup) {
                $type  = $item->markup_type;
                $value = $item->markup_value ?? 0;
            }
            // Category fallback
            elseif ($item->category) {
                $type  = $item->category->markup_type;
                $value = $item->category->markup_value ?? 0;
            }

            if ($type === 'percent') {
                return $base + ($base * $value / 100);
            }

            if ($type === 'fixed') {
                return $base + $value;
            }

            return $base;
        };


        /* --------------------------------------------------
         | APPLY PRICES
         -------------------------------------------------- */

        foreach ($allProducts as $item) {

            $key = $item->category_id . '-' . $item->price_group;

            $base = $priceMap[$key]->price ?? 0;

            $withMarkup = $applyMarkup($base, $item);

            $item->start_from = $withMarkup > 0
                ? CartService::addVat((float) $withMarkup)
                : 0;
        }


        /* --------------------------------------------------
         | REMAINING YOUR EXISTING LOGIC
         -------------------------------------------------- */

        $optionTypes = OptionType::with(['optionValues' => function ($query) {
		$query->where('show_in_options', 1)

			// ❌ Remove Please Select
				->whereRaw("LOWER(TRIM(value)) NOT LIKE 'please select%'")

				->orderByRaw("
					CASE
						WHEN LOWER(TRIM(value)) LIKE 'no %'
						  OR LOWER(TRIM(value)) LIKE 'not %'
						  OR LOWER(TRIM(value)) LIKE 'none %'
						  OR LOWER(TRIM(value)) LIKE 'do not %'
						  OR LOWER(TRIM(value)) LIKE 'out of spec%'
						THEN 2
						ELSE 1
					END
				")
				->orderBy('value', 'ASC');

		}])
		->where('show_on_product_detail', 1)
		->where('category_id', $product->category_id)
		->get();

        $systemTypes = PriceTable::where('category_id', $product->category_id)
            ->select('system_type')
            ->distinct()
            ->get();

        $optTypes = OptionType::where('category_id', $product->category_id)
            ->where('show_on_product_detail', 1)
            ->get();

        $option = [];
		foreach ($optTypes as $o) {

			$option[$o->name] = OptionValue::where('option_type_id', $o->id)
				->where('show_in_options', 1)
				->orderByRaw("
					CASE
						WHEN LOWER(TRIM(value)) LIKE 'please select%' THEN 0
						WHEN LOWER(TRIM(value)) REGEXP '^(no |not |none |do not |out of spec)' THEN 2
						ELSE 1
					END
				")
				->orderBy('value', 'ASC')
				->get();
		}   
      // echo "<pre>";print_r($option);exit;  
        $testimonial = Testimonial::where('approved', 1)->get();

        $price = PriceTable::where('category_id', $product->category_id)->first();

        $homeSections = HomeSection::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->groupBy('type');


        return view('pages.product-detial', compact(
            'product',
            'relatedProducts',
            'optionTypes',
            'testimonial',
            'price',
            'systemTypes',
            'option',
            'homeSections'
        ));
    }


    /* --------------------------------------------------
     | FALLBACK LIST MODE (unchanged)
     -------------------------------------------------- */

    $products = Product::with(['brand', 'category', 'images', 'reviews.user'])
        ->where('is_active', 1)
        ->take(4)
        ->get();

    $categories = Category::with('children')->whereNull('parent_id')->get();
    $brands = Brand::all();
    $testimonial = Testimonial::where('approved', 1)->get();

    return view('pages.product-detial', compact(
        'products',
        'categories',
        'brands',
        'testimonial'
    ));
}


    /**
     * Display the thank you page.
     *
     * @return \Illuminate\View\View
     */
    public function thank_you()
    {
        return view('pages.thank-you');
    }
	
	public function getPrice(Request $request)
{
    $request->validate([
        'width' => 'required|numeric|min:1',
        'height' => 'required|numeric|min:1',
        'unit' => 'required|in:cm,mm',
        'category_id' => 'required',
        'price_group' => 'required',
        'system_type' => 'nullable|string',
    ]);

    /* --------------------------------------------------
     | Convert CM → MM
     -------------------------------------------------- */
    $width  = $request->unit === 'cm' ? $request->width * 10 : $request->width;
    $height = $request->unit === 'cm' ? $request->height * 10 : $request->height;

    /* --------------------------------------------------
     | Fetch Product + Category (for markup)
     -------------------------------------------------- */
    $product = null;

	if ($request->product_id) {
		$product = Product::find($request->product_id);
	}
	//echo "<pre>";print_r($product);exit;
    $category = \App\Models\Category::find($request->category_id);

    /* --------------------------------------------------
     | Helper → Apply Markup (Product > Category)
     -------------------------------------------------- */
    $applyMarkup = function ($base) use ($product, $category) {

			// Product priority
			if ($product && $product->use_custom_markup) {
				$type  = $product->markup_type;
				$value = $product->markup_value ?? 0;
			}
			// Category fallback
			elseif ($category && $category->markup_type) {
				$type  = $category->markup_type;
				$value = $category->markup_value ?? 0;
			}
			else {
				return $base;
			}

			if ($type === 'percent') {
				return $base + ($base * $value / 100);
			}

			return $base + $value;
		};

    /* --------------------------------------------------
     | Base Query
     -------------------------------------------------- */
    $query = PriceTable::where('category_id', $request->category_id)
        ->where('price_group', $request->price_group);

    /* --------------------------------------------------
     | SMART SYSTEM TYPE MATCHING
     -------------------------------------------------- */
    $matched = null;

	if (!empty($request->system_type)) {

		$requested = trim(strtolower($request->system_type));

		$allSystemTypes = PriceTable::where('category_id', $request->category_id)
			->distinct()
			->pluck('system_type')
			->map(fn ($v) => trim($v)) // remove spaces
			->toArray();


    /* ---------------------------------
     | 1️⃣ EXACT MATCH (priority)
     --------------------------------- */
    foreach ($allSystemTypes as $sys) {
        if (strtolower($sys) === $requested) {
            $matched = $sys;
            break;
        }
    }


    /* ---------------------------------
     | 2️⃣ FUZZY MATCH (fallback only)
     --------------------------------- */
    if (!$matched) {
        foreach ($allSystemTypes as $sys) {
            if (
                stripos($requested, $sys) !== false ||
                stripos($sys, $requested) !== false
            ) {
                $matched = $sys;
                break;
            }
        }
    }


    /* ---------------------------------
     | APPLY FILTER
     --------------------------------- */
    if ($matched) {
        $query->where('system_type', $matched); // EXACT instead of LIKE
    }
}

    /* --------------------------------------------------
     | 1️⃣ Exact Match
     -------------------------------------------------- */
    $exact = (clone $query)
        ->where('width', $width)
        ->where('drop', $height)
        ->first();
	\Log::info([
		'base' => $exact->price ?? null,
		'product_markup' => $product?->markup_value,
		'category_markup' => $category?->markup_value,
	]);

    if ($exact) {
        $final = CartService::addVat((float) $applyMarkup($exact->price));

        return response()->json([
            'success' => true,
            'price' => $final,
        ]);
    }

    /* --------------------------------------------------
     | 2️⃣ Min / Max / Closest Logic
     -------------------------------------------------- */

    $min = (clone $query)
        ->orderBy('width', 'asc')
        ->orderBy('drop', 'asc')
        ->first();

    $max = (clone $query)
        ->orderBy('width', 'desc')
        ->orderBy('drop', 'desc')
        ->first();

    $nextWidth = (clone $query)
        ->where('width', '>', $width)
        ->orderBy('width', 'asc')
        ->first();

    $nextDrop = (clone $query)
        ->where('drop', '>', $height)
        ->orderBy('drop', 'asc')
        ->first();

    if ($nextWidth && $nextDrop) {

        $nextPrice = (clone $query)
            ->where('width', $nextWidth->width)
            ->where('drop', $nextDrop->drop)
            ->first();

        if ($nextPrice) {
            $final = CartService::addVat((float) $applyMarkup($nextPrice->price));

            return response()->json([
                'success' => true,
                'price' => $final,
            ]);
        }
    }

    /* --------------------------------------------------
     | 3️⃣ Out of range
     -------------------------------------------------- */

    $min_width = $min->width;
    $min_drop  = $min->drop;

    $max_width = $max->width;
    $max_drop  = $max->drop;

    if ($request->unit === 'cm') {
        $min_width /= 10;
        $min_drop  /= 10;
        $max_width /= 10;
        $max_drop  /= 10;
    }

    return response()->json([
        'success' => false,
        'message' => "The dimensions you have entered are not available. Please enter a size from {$min_width} × {$min_drop} to {$max_width} × {$max_drop}.",
    ]);
}

private function applyMarkup($basePrice, $product = null, $category = null)
{
    // Priority 1 → Product
    if ($product && $product->use_custom_markup) {
        $type  = $product->markup_type;
        $value = $product->markup_value;
    }
    // Priority 2 → Category
    elseif ($category) {
        $type  = $category->markup_type;
        $value = $category->markup_value;
    }
    // No markup
    else {
        return $basePrice;
    }

    return $type === 'percent'
        ? $basePrice + ($basePrice * $value / 100)
        : $basePrice + $value;
}

public function filter(Request $request)
{
    // ✅ BASE QUERY
    $query = Product::query()
        ->where('products.is_active', 1)
        ->whereHas('category', function ($q) {
            $q->where('status', 1);
        });

    /* ===========================
       CATEGORY FILTER
    ============================ */
    if (!empty($request->category_id) && $request->category_id !== 'all') {

        $single_cat = Category::where('slug', $request->category_id)
            ->where('status', 1)
            ->first();

        if ($single_cat) {
            $categoryIds = $single_cat->getAllChildrenIds()->toArray();
            $categoryIds[] = $single_cat->id;

            $query->whereIn('products.category_id', $categoryIds);
        } else {
            $query->whereRaw('1 = 0');
        }
    }

    /* ===========================
       BRAND FILTER
    ============================ */
    if (!empty($request->brand) && $request->brand !== 'all') {

        $brand = Brand::where('slug', $request->brand)
            ->where('is_active', 1)
            ->first();

        if ($brand) {
            $query->where('products.brand_id', $brand->id);
        }
    }

    /* ===========================
       OTHER FILTERS
    ============================ */
    if ($request->color && $request->color !== 'all') {
        $query->where('color_id', $request->color);
    }

    if ($request->size && $request->size !== 'all') {
        $query->where('slat_size', $request->size);
    }

    if ($request->material && $request->material !== 'all') {
        $material = strtolower($request->material);

        $query->whereHas('material', function ($q) use ($material) {
            if ($material === 'fiberglass') {
                $q->whereRaw("LOWER(name) REGEXP 'fiberglass|fibreglass|\\bfg\\b'");
            } elseif ($material === 'recycled') {
                $q->whereRaw("LOWER(name) LIKE '%recycled%'");
            } else {
                $q->whereRaw("LOWER(name) LIKE ?", ["%{$material}%"]);
            }
        });
    }

    if ($request->child_safety && $request->child_safety !== 'all') {
        $query->where('child_safety', $request->child_safety);
    }

    if (!empty($request->fabric_properties) && $request->fabric_properties !== 'all') {
        $query->whereRaw("FIND_IN_SET(?, fabric_properties)", [$request->fabric_properties]);
    }

    /* ===========================
       ROOM TYPE FILTER
    ============================ */
    if ($request->type) {

        $typeCategories = [
            'Kitchen' => [19,20,21,22,23,24,25,26,27,28,29,30,31,32,33,34,35],
            'Bathroom' => [19,20,21,22,23,24,25,26,27,28,29,30,31,32,33,34,35,50,52],
            'Bedroom' => [50,52,18,39,40,43,44],
            'Living Room' => [19,20,21,22,23,24,25,26,27,28,29,30,31,32,33,34,35,50,52,18,39,40,43,44,36,37,38,41,42],
            'Office' => [19,20,21,22,23,24,25,26,27,28,29,30,31,32,33,34,35,50,52,18,39,40],
        ];

        $categories = $typeCategories[$request->type] ?? [];

        if (!empty($categories)) {
            $query->whereIn('products.category_id', $categories);
        }
    }

    /* ===========================
       SORTING (🔥 FIXED)
    ============================ */
  $sort = $request->get('sort');

if (in_array($sort, ['price_low_high', 'price_high_low'])) {

    $query->addSelect([
        'base_price' => PriceTable::selectRaw('MIN(price)')
            ->whereColumn('price_tables.category_id', 'products.category_id')
            ->whereColumn('price_tables.price_group', 'products.price_group')
    ]);

    if ($sort == 'price_low_high') {
        $query->orderBy('base_price', 'asc');
    } else {
        $query->orderBy('base_price', 'desc');
    }

} elseif ($sort == 'name_a_z') {
    $query->orderBy('products.name', 'asc');

} elseif ($sort == 'name_z_a') {
    $query->orderBy('products.name', 'desc');

} else {
    $query->orderBy('products.id');
}
    /* ===========================
       COUNT
    ============================ */
    $totalFilteredCount = (clone $query)->count('products.id');

    /* ===========================
       PAGINATION
    ============================ */
    $products = $query->with('category')->paginate(96);

    /* ===========================
       PRICE CALCULATION (DISPLAY ONLY)
    ============================ */
    foreach ($products as $product) {
        $base = PriceTable::where('category_id', $product->category_id)
            ->where('price_group', $product->price_group)
            ->orderBy('price', 'asc')
            ->value('price') ?? 0;

        $withMarkup = $this->applyMarkup((float) $base, $product, $product->category);
        $product->start_from = $withMarkup > 0 ? CartService::addVat((float) $withMarkup) : 0;
    }

    /* ===========================
       RESPONSE
    ============================ */
    return response()->json([
        'html'  => view('pages.product.product-list', compact('products'))->render(),
        'count' => $totalFilteredCount,
    ]);
}


	public function byBrand(Request $request)
    {
        $request->validate([
            'brand' => 'required|string',
        ]);

        $kits = PriceTable::where('system_type', $request->brand)->where('price_group',$request->price_group)
                    ->get(['id', 'code','price']); 
				//	echo "<pre>";print_r($kits);exit;

        return response()->json($kits);
    }
	public function getKitprice(Request $request)
    {
        $request->validate([
            'kit_id' => 'required|string',
        ]);

        $kit = PriceTable::where('id', $request->kit_id)->first();

        if ($kit) {
            $product = $request->product_id ? Product::find($request->product_id) : null;
            $categoryId = $request->category_id ?: $kit->category_id;
            $category = $categoryId ? Category::find($categoryId) : null;
            $withMarkup = $this->applyMarkup((float) $kit->price, $product, $category);
            $kit->price = $withMarkup > 0 ? CartService::addVat((float) $withMarkup) : 0;
        }

        return response()->json($kit);
    }
	public function show(string $slug)
    {
        $page = Page::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        return view('pages.show', compact('page'));
    }
	public function ajaxSearch(Request $request)
	{
		$query = $request->q;

		if (!$query) {
			return response()->json([]);
		}

		$products = Product::where('name', 'LIKE', "%{$query}%")
			->orWhere('code', 'LIKE', "%{$query}%")
			->orWhere('material', 'LIKE', "%{$query}%")
			->orWhere('color', 'LIKE', "%{$query}%")
			->orWhere('pages', 'LIKE', "%{$query}%")
			->orWhere('properties', 'LIKE', "%{$query}%")
			->limit(10)
			->get();
		$page = Page::where('name', 'LIKE', "%{$query}%")
				->where('is_active', true)
				->firstOrFail();
		$products = Product::with(['brand', 'category', 'images', 'color'])
					->where('is_active', 1)
					->take(4)
					->get();
		return response()->json($products);
	}

private function getAutoOffer($cartTotal)
{
    $offers = \App\Models\Offer::where('auto_apply', 1)
        ->where('is_active', 1)
        ->where(function ($q) use ($cartTotal) {
            $q->whereNull('min_order_value')
              ->orWhere('min_order_value', '<=', $cartTotal);
        })
        ->where(function ($q) {
            $q->whereNull('starts_at')
              ->orWhere('starts_at', '<=', now());
        })
        ->where(function ($q) {
            $q->whereNull('ends_at')
              ->orWhere('ends_at', '>=', now());
        })
        ->orderBy('priority', 'asc')
        ->get(); // ✅ MUST BE GET

    return $offers->filter(function ($offer) {
        return $this->isOfferUsable($offer);
    });
}

private function applyOffer($cartTotal, $offer)
{
    if (!$offer) return 0;

    if ($offer->type === 'percentage') {
        return ($cartTotal * $offer->value) / 100;
    }

    return $offer->value;
}
private function isOfferUsable($offer)
{
    if (!auth()->check()) {
        return true; // guests allowed
    }

    $userUsageCount = \DB::table('offer_usages')
        ->where('offer_id', $offer->id)
        ->where('user_id', auth()->id())
        ->count();

    if ($offer->usage_limit_per_user &&
        $userUsageCount >= $offer->usage_limit_per_user) {
        return false;
    }

    return true;
}
}
