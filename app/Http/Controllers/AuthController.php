<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use App\Models\Offer;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Password;
use App\Mail\WelcomeNewUserMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;


class AuthController extends Controller
{
    /**
     * Show the login form
     */
    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Handle login request
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|min:6',
        ]);

        if ($validator->fails()) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()->all()
                ]);
            }
            return back()->withErrors($validator)->withInput();
        }

        $credentials = $request->only('email', 'password');
        $remember = $request->has('remember');
	
        if (Auth::attempt($credentials, $remember)) {
		
           // return redirect()->intended(route('home'));
            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Welcome back, ' . Auth::user()->name . '!',
                  //  'redirect' => route('home')
				     'redirect' => $request->input('redirect_url') ?? url()->previous(),

                ]);
            }
			if ($request->filled('redirect')) {
				return redirect()->to($request->redirect);
			}
			if ($request->filled('redirect_url')) {
				return redirect($request->redirect_url)->with('success', 'Welcome back, ' . Auth::user()->name . '!');
			}

            return redirect()->intended(route('home'))->with('success', 'Welcome back, ' . Auth::user()->name . '!');
        }

        if ($request->ajax()) {
            return response()->json([
                'success' => false,
                'errors' => ['The provided credentials do not match our records.']
            ]);
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->withInput();
    }

    /**
     * Show the registration form
     */
    public function showRegisterForm()
    {
        return view('auth.register');
    }

    /**
     * Handle registration request
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()->all()
                ]);
            }
            return back()->withErrors($validator)->withInput();
        }
		$plainPassword = $request->password;
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'user', // Default role
            'is_admin' => false,
        ]);
		$offer = Offer::where('slug','joining-offer')->first();
		$offerName = $offer?->title ?? '';
		$offerCode = "No Code Required, Offer will be auto applied";

		try {
			Mail::to($user->email)->send(
				new WelcomeNewUserMail($user, $plainPassword, $offerName, $offerCode)
			);
		} catch (Throwable $e) {
			Log::error('Failed to send welcome email after registration.', [
				'user_id' => $user->id,
				'email' => $user->email,
				'error' => $e->getMessage(),
			]);
		}

        Auth::login($user);
		
        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Account created successfully! Welcome, ' . $user->name . '!',
                'redirect' => route('home')
            ]);
        }
		
        return redirect()->route('home')->with('success', 'Account created successfully! Welcome, ' . $user->name . '!');
    }

    /**
     * Handle logout request
     */
    public function logout(Request $request)
    {
        Auth::logout();
        
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        
        return redirect()->route('home')->with('success', 'You have been logged out successfully.');
    }
	public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            return response()->json([
                'success' => true,
                'message' => 'Reset link sent successfully.'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Unable to send reset link.'
        ], 400);
    }

	public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:6|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json([
                'success' => true,
                'message' => 'Password reset successfully.'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Invalid token or email.'
        ], 400);
    }

}
