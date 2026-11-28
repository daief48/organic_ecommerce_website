<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Logo;
use DomainException;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    private const KEYS = ['shop_name', 'phone', 'email', 'address', 'footer_text', 'announcement', 'free_delivery_above', 'bkash_number', 'nagad_number', 'advance_cod_above', 'advance_amount', 'max_pending_orders'];

    /** What a blank field is saved as; other keys are saved as null. A null max_pending_orders falls back to the default. */
    private const BLANK = ['free_delivery_above' => '0', 'advance_cod_above' => '0'];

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
            'advance_cod_above' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'advance_amount' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'max_pending_orders' => ['nullable', 'integer', 'min:1', 'max:50'],
            // the dimension cap keeps GD within the PHP memory limit
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=3000,max_height=3000'],
        ], [
            'logo.dimensions' => 'লোগোর প্রস্থ ও উচ্চতা সর্বোচ্চ ৩০০০ পিক্সেল হতে পারবে।',
        ], [
            'advance_cod_above' => 'অগ্রিমের সীমা',
            'advance_amount' => 'অগ্রিমের পরিমাণ',
            'max_pending_orders' => 'সর্বোচ্চ অপেক্ষমাণ অর্ডার',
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
                Setting::put($key, $data[$key] !== null ? (string) $data[$key] : (self::BLANK[$key] ?? null));
            }
        }

        return redirect()->route('admin.settings.edit')->with('success', 'সেটিংস সংরক্ষণ করা হয়েছে।');
    }
}
