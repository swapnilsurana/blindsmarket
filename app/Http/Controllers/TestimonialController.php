<?php
namespace App\Http\Controllers;
use App\Models\Testimonial;
use Illuminate\Http\Request;

class TestimonialController extends Controller {
    public function index(){ return Testimonial::where('approved',1)->paginate(20); }
    public function store(Request $r){ $data = $r->validate(['name'=>'nullable','message'=>'required']); $t = Testimonial::create($data); return response()->json($t,201); }
}
