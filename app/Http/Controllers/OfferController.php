<?php
namespace App\Http\Controllers;
use App\Models\Offer;
use Illuminate\Http\Request;

class OfferController extends Controller {
    public function index(){ return Offer::with('product','brand')->paginate(20); }
	
    public function show($slug){  $offer = Offer::where('slug', $slug)
        ->where('is_active', 1)
        ->firstOrFail();

    return view('offers.show', compact('offer'));}
   
}
