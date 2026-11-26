<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Shop\CheckoutController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $request->merge([
            'phone' => CheckoutController::normalisePhone($request->input('phone')),
            'email' => is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) ?: null : $request->input('email'),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:'.CheckoutController::PHONE_REGEX, 'unique:users,phone'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'address' => ['nullable', 'string', 'max:500'],
            'password' => ['required', 'string', 'min:8', 'max:200', 'confirmed'],
        ], [
            'phone.regex' => 'সঠিক ১১ সংখ্যার মোবাইল নম্বর দিন (01XXXXXXXXX)।',
            'phone.unique' => 'এই মোবাইল নম্বরে আগে থেকেই অ্যাকাউন্ট আছে।',
            'email.unique' => 'এই ইমেইলে আগে থেকেই অ্যাকাউন্ট আছে।',
            'password.min' => 'পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে।',
            'password.confirmed' => 'দুইবার লেখা পাসওয়ার্ড মেলেনি।',
        ]);

        // role is fixed here: self registration can only ever create customers.
        // Earlier guest orders are deliberately not claimed by matching the phone number (it is unverified).
        $user = User::create($data + ['role' => 'customer', 'is_active' => true]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('account.index'))->with('success', 'আপনার অ্যাকাউন্ট তৈরি হয়েছে।');
    }
}
