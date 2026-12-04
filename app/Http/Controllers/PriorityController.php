<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Services\PriorityService;
use Illuminate\Http\Request;

class PriorityController extends Controller
{
    public function validateCart(Request $request, PriorityService $priorityService)
    {
        $cartItems = $this->getCartItems();
        $validation = $priorityService->validate($cartItems, $request->postcode);

        return response()->json($validation);
    }

    public function toggle(Request $request, PriorityService $priorityService)
    {
        $cartItems = $this->getCartItems();
        $validation = $priorityService->validate($cartItems, $request->postcode);
        $selected = $request->boolean('priority_service') && $validation['eligible'];

        session()->put('priority_service', $selected);

        return response()->json([
            'selected' => $selected,
            'validation' => $validation,
        ]);
    }

    private function getCartItems()
    {
        if (auth()->check()) {
            return Cart::with('product.category')->where('user_id', auth()->id())->get();
        }

        return Cart::with('product.category')
            ->whereNull('user_id')
            ->where('session_id', session()->getId())
            ->get();
    }
}
