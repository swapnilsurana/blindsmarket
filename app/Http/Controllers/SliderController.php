<?php
namespace App\Http\Controllers;
use App\Models\Slider;
use Illuminate\Http\Request;

class SliderController extends Controller {
    public function index(){ return Slider::where('is_active',1)->orderBy('position')->get(); }
    public function store(Request $r){ $data=$r->validate(['image'=>'required','title'=>'nullable']); $s=Slider::create($r->all()); return response()->json($s,201); }
    public function destroy($id){ Slider::findOrFail($id)->delete(); return response()->json(null,204); }
}
