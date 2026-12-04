<?php
namespace App\Http\Controllers;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WishlistController extends Controller {
    public function index(){ return Wishlist::with('product')->where('user_id',Auth::id())->get(); }
    public function store(Request $r){ $r->validate(['product_id'=>'required|exists:products,id']); $w = Wishlist::firstOrCreate(['user_id'=>Auth::id(),'product_id'=>$r->product_id]); return response()->json($w,201); }
    public function destroy($id){ $w = Wishlist::where('user_id',Auth::id())->findOrFail($id); $w->delete(); return response()->json(null,204); }
}
