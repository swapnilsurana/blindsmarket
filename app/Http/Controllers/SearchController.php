<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\DB;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Categories;
use App\Models\Page;
use App\Models\Offer;
use App\Models\Color;
use App\Models\Material;
use App\Models\OptionType;
use App\Models\Tag;

class SearchController extends Controller
{
    /**
     * Global Predictive Search
     */
    public function globalSearch(Request $request)
    {
        $query = trim($request->q);

        if (!$query || strlen($query) < 2) {
            return response()->json([]);
        }

        /*
        |--------------------------------------------------------------------------
        | PRODUCTS SEARCH
        |--------------------------------------------------------------------------
        */
        $products = Product::with([
                'color:id,name',
                'material:id,name',
                'brand:id,name',
                'category:id,name,slug',
                'tags:id,name'
            ])
            ->where('is_active', 1)
            ->where(function ($q) use ($query) {

                // Direct Fields
                $q->where('name', 'LIKE', "%{$query}%")
                  ->orWhere('sku', 'LIKE', "%{$query}%")
                  ->orWhere('fabric_code', 'LIKE', "%{$query}%")
                  ->orWhere('range', 'LIKE', "%{$query}%")
                  ->orWhere('blind_type_code', 'LIKE', "%{$query}%")
                  ->orWhere('fabric_properties', 'LIKE', "%{$query}%");

                
            })
            ->limit(6)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | CATEGORIES SEARCH
        |--------------------------------------------------------------------------
        */
        $categories = Categories::where('status', 1)
            ->where(function ($q) use ($query) {
                $q->where('name', 'LIKE', "%{$query}%");
            })
            ->limit(5) 
            ->get();

        /*
        |--------------------------------------------------------------------------
        | COLORS SEARCH
        |--------------------------------------------------------------------------
        */
		
        $colors = Color::where('is_active', 1)
            ->where(function ($q) use ($query) {
                $q->where('name', 'LIKE', "%{$query}%");
                  
            })
            ->limit(5) 
            ->get();
			
        /*
        |--------------------------------------------------------------------------
        | COLORS SEARCH
        |--------------------------------------------------------------------------
        */
        $materials = Material::where('is_active', 1)
            ->where(function ($q) use ($query) {
                $q->where('name', 'LIKE', "%{$query}%");
                  
            })
            ->limit(5) 
            ->get();

		$materials = $query = strtolower($query);

$materials = DB::table('materials')
    ->where('is_active', 1)
    ->where('name', 'LIKE', "%{$query}%")
    ->pluck('name')
    ->map(function ($name) {

        $name = strtolower($name);

        if (str_contains($name, 'pvc')) return 'PVC';
        if (str_contains($name, 'cotton')) return 'Cotton';
        if (str_contains($name, 'linen')) return 'Linen';
        if (str_contains($name, 'vinyl')) return 'Vinyl';
        if (str_contains($name, 'polyester')) return 'Polyester';
        if (preg_match('/fiberglass|fibreglass|\bfg\b/', $name)) return 'Fiberglass';
        if (str_contains($name, 'recycled')) return 'Recycled';

        return null;

    })
    ->filter()
    ->unique()
    ->values();;
        /*
        |--------------------------------------------------------------------------
        | PAGES SEARCH
        |--------------------------------------------------------------------------
        */
        $pages = Page::where('is_active', 1)
            ->where(function ($q) use ($query) {
                $q->where('title', 'LIKE', "%{$query}%");
            })
            ->limit(5)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | OFFERS SEARCH
        |--------------------------------------------------------------------------
        */
        $offers = Offer::where('is_active', 1)
            ->where(function ($q) use ($query) {
                $q->where('title', 'LIKE', "%{$query}%");
            })
            ->limit(5)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | OPTION TYPES SEARCH
        |--------------------------------------------------------------------------
        */
        $optionTypes = OptionType::with('category:id,name,slug')
            ->where('name', 'LIKE', "%{$query}%")
            ->limit(5)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | TAGS SEARCH
        |--------------------------------------------------------------------------
        */
        $tags = Tag::where('name', 'LIKE', "%{$query}%")
            ->limit(5)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Structured Response
        |--------------------------------------------------------------------------
        */
        return response()->json([
            'products'      => $products,
            'categories'    => $categories,
            'pages'         => $pages,
            'offers'        => $offers,
            'option_types'  => $optionTypes,
            'tags'          => $tags,
            'colors'          => $colors,
            'materials'          => $materials,
        ]);
    }
}