<?php
namespace App\Http\Controllers;
use App\Models\ProductVariant;
use Illuminate\Http\Request;

class VariantController extends Controller {
    public function index($productId){ return ProductVariant::where('product_id',$productId)->get(); }
    public function store(Request $r){ $data = $r->validate(['product_id'=>'required|exists:products,id','price'=>'nullable|numeric']); $v = ProductVariant::create($data); return response()->json($v,201); }
    public function destroy($id){ ProductVariant::findOrFail($id)->delete(); return response()->json(null,204); }
}
