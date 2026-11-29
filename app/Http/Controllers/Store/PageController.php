<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\DeliveryZone;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function about()
    {
        return view('store.about', [
            'zones' => DeliveryZone::active()->get(),
            'productCount' => ProductController::visible()->has('activeVariants')->count(),
            'categoryCount' => Category::active()->count(),
        ]);
    }

    public function contact()
    {
        return view('store.contact');
    }

    public function send(Request $request)
    {
        // accept phone numbers typed with Bengali digits
        if (is_string($phone = $request->input('phone'))) {
            $request->merge(['phone' => strtr($phone, array_combine(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], range(0, 9)))]);
        }

        // a line break is one character to the textarea's maxlength, but arrives as two
        if (is_string($message = $request->input('message'))) {
            $request->merge(['message' => str_replace("\r\n", "\n", $message)]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9\s\-]{5,18}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        ContactMessage::create($data);

        return redirect()->route('contact')->with('success', 'আপনার বার্তা পেয়েছি। শিগগিরই যোগাযোগ করব।');
    }
}
