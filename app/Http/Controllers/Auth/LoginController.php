<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Shop\CheckoutController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    private const ATTEMPTS_PER_ACCOUNT = 5;

    private const ATTEMPTS_PER_IP = 30;

    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'max:200'],
        ], [
            'login.required' => 'মোবাইল নম্বর বা ইমেইল দিন।',
            'password.required' => 'পাসওয়ার্ড দিন।',
        ]);

        $login = trim($data['login']);
        $isEmail = str_contains($login, '@');
        $identifier = $isEmail ? Str::lower($login) : CheckoutController::normalisePhone($login);

        // per account+IP against guessing, per IP against trying many accounts
        $keys = [
            'login:'.$identifier.'|'.$request->ip() => self::ATTEMPTS_PER_ACCOUNT,
            'login-ip:'.$request->ip() => self::ATTEMPTS_PER_IP,
        ];

        foreach ($keys as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages([
                    'login' => 'অনেকবার চেষ্টা হয়েছে। '.bn(RateLimiter::availableIn($key)).' সেকেন্ড পরে আবার চেষ্টা করুন।',
                ]);
            }
        }

        $credentials = [$isEmail ? 'email' : 'phone' => $identifier, 'password' => $data['password']];

        if (! Auth::attemptWhen($credentials, fn (User $user) => $user->is_active, $request->boolean('remember'))) {
            foreach (array_keys($keys) as $key) {
                RateLimiter::hit($key, 60);
            }

            throw ValidationException::withMessages([
                'login' => 'তথ্য সঠিক নয়, অথবা অ্যাকাউন্টটি বন্ধ আছে।',
            ]);
        }

        RateLimiter::clear(array_key_first($keys));
        $request->session()->regenerate(); // keeps the cart, replaces the session id

        return redirect()->intended(route($request->user()->homeRoute()))->with('success', 'স্বাগতম, '.$request->user()->name.'!');
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'আপনি লগ আউট করেছেন।');
    }
}
