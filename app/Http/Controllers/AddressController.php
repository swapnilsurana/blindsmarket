<?php
namespace App\Http\Controllers;
use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AddressController extends Controller {
    public function index(){ return Address::where('user_id',Auth::id())->get(); }
    public function store(Request $r){ $data = $r->validate(['address'=>'required','city'=>'nullable']); $data['user_id'] = Auth::id(); $a = Address::create($data); return response()->json($a,201); }
    public function update(Request $r,$id){ $a = Address::where('user_id',Auth::id())->findOrFail($id); $a->update($r->only(['label','address','city','state','postal_code','country','is_default'])); return response()->json($a); }
    public function destroy($id){ $a = Address::where('user_id',Auth::id())->findOrFail($id); $a->delete(); return response()->json(null,204); }
}
