<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Logo;
use DomainException;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    private const KEYS = ['shop_name', 'phone', 'email', 'address', 'footer_text', 'announcement', 'free_delivery_above', 'bkash_number', 'nagad_number'];

    public function edit()
    {
        return view('admin.settings.edit', ['values' => Setting::allCached()]);
    }

    public function update(Request $request)
    {
        $number = ['nullable', 'string', 'max:30', 'regex:/^[0-9০-৯+\- ]+$/u'];

        $data = $request->validate([
            'shop_name' => ['required', 'string', 'max:100'],
            'phone' => $number,
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'footer_text' => ['nullable', 'string', 'max:500'],
            'announcement' => ['nullable', 'string', 'max:255'],
            'free_delivery_above' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'bkash_number' => $number,
            'nagad_number' => $number,
            // the dimension cap keeps GD within the PHP memory limit
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=3000,max_height=3000'],
        ], [
            'logo.dimensions' => 'লোগোর প্রস্থ ও উচ্চতা সর্বোচ্চ ৩০০০ পিক্সেল হতে পারবে।',
        ]);

        // Install the logo first so a broken file does not leave the form half saved.
        if ($file = $request->file('logo')) {
            try {
                Logo::install($file->getRealPath());
            } catch (DomainException $e) {
                return back()->withInput($request->except('logo'))->with('error', $e->getMessage());
            }
        }

        foreach (self::KEYS as $key) {
            // only touch what was submitted, so a partial request can not wipe settings
            if (array_key_exists($key, $data)) {
                Setting::put($key, $data[$key] !== null ? (string) $data[$key] : ($key === 'free_delivery_above' ? '0' : null));
            }
        }

        return redirect()->route('admin.settings.edit')->with('success', 'সেটিংস সংরক্ষণ করা হয়েছে।');
    }
}
