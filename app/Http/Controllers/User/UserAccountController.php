<?php
namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\CustomerAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserAccountController extends Controller
{
    /* Orders List */
    public function orders()
    {
        $orders = Order::where('user_id', Auth::id())
		    ->withCount('items')
            ->latest()
            ->paginate(10);

        return view('user.orders.index', compact('orders'));
    }

    /* Single Order */
    public function orderShow(Order $order)
    {
        abort_if($order->user_id !== Auth::id(), 403);
		$order->load([
        'items.product',
        'customerAddress', // 👈 direct address mapping
    ]);


        return view('user.orders.show', compact('order'));
    }

    /* Change Password Page */
    public function changePassword()
    {
        return view('user.password.change');
    }

    /* Update Password */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|min:8|confirmed',
        ]);

        if (!Hash::check($request->current_password, Auth::user()->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect']);
        }

        Auth::user()->update([
            'password' => Hash::make($request->password),
        ]);

        return back()->with('success', 'Password updated successfully');
    }
	 public function editProfile()
    {
		$address = CustomerAddress::where('user_id', Auth::id())->first();

        return view('user.profile.edit', [
            'user' => Auth::user(),
			'address'=> $address
        ]);
    }

  public function updateProfile(Request $request)
{
    $user = Auth::user();

    $request->validate([
        'name'  => 'required|string|max:255',
        'email' => 'required|email|unique:users,email,' . $user->id,
        'phone' => 'nullable|string|max:20',
        'profile_image' => 'nullable|image|max:2048',
    ]);

    if ($request->hasFile('profile_image')) {
        $user->profile_image = $request->file('profile_image')
            ->store('users/profile-images', 'public');
    }

    // FORCE update (no mass-assignment issues)
    $user->name  = $request->name;
    $user->email = $request->email;
    $user->phone = $request->phone;
    $user->save();
	$address = CustomerAddress::where('user_id', Auth::id())->first();
	$address->address  = $request->address;
    $address->apartment = $request->apartment;
    $address->city = $request->city;
    $address->state = $request->state;
    $address->country = $request->country;
    $address->zipcode = $request->zipcode;
    $address->save();
    return back()->with('success', 'Profile updated successfully');
}


}
