<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function loadlogin()
    {
        return view('login');
    }

    public function loadregister()
    {
        return view('register');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:255',
            'password' => 'required|string',
        ]);

        // Rate limiting: max 5 attempts per minute per IP+username
        $throttleKey = Str::lower($request->input('username')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return redirect()->back()->withInput()->with(
                'error',
                "Too many login attempts. Please try again in {$seconds} seconds."
            );
        }

        $user = User::where('username', $request->input('username'))->first();

        if ($user && Hash::check($request->input('password'), $user->password)) {
            RateLimiter::clear($throttleKey);
            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();
            $user->update(['isactive' => 1]);

            return redirect()->intended($this->redirectDash());
        }

        RateLimiter::hit($throttleKey, 60);

        return redirect()->back()->withInput()->with('error', 'Invalid credentials. Please try again.');
    }

    public function redirectDash(): string
    {
        if (Auth::user()?->role == 0) {
            return '/user/index';
        }
        return '/dashboard';
    }

    public function register(Request $request)
    {
        $request->validate([
            'fullname' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username',
            'password' => 'required|string|min:8|confirmed',
            'email'    => 'required|email|max:255|unique:users,email',
        ]);

        try {
            User::create([
                'fullname'          => $request->fullname,
                'username'          => $request->username,
                'email'             => $request->email,
                'password'          => Hash::make($request->password),
                'email_verified_at' => now(),
            ]);
            return redirect()->route('login')->with('success', 'Registration successful. Please log in.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Registration failed. Please try again.');
        }
    }

    public function logoutx(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            $user->update(['isactive' => 0]);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
