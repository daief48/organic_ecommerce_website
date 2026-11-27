<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BannerController extends Controller
{
    public function index(Request $request)
    {
        $banners = Banner::query()
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")->orWhere('highlight', 'like', "%{$term}%")))
            ->when($request->query('status'), fn ($q, $status) => $q->where('is_active', $status === 'active'))
            ->orderBy('sort_order')->orderBy('id')
            ->paginate(12)->withQueryString();

        // read-only counts for the summary tiles
        $stats = ['total' => Banner::count(), 'active' => Banner::where('is_active', true)->count()];

        return view('admin.banners.index', compact('banners', 'stats'));
    }

    public function create()
    {
        return view('admin.banners.form', ['banner' => new Banner(['sort_order' => 0, 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $this->save($request, new Banner);

        return redirect()->route('admin.banners.index')->with('success', 'ব্যানার যোগ করা হয়েছে।');
    }

    public function edit(Banner $banner)
    {
        return view('admin.banners.form', compact('banner'));
    }

    public function update(Request $request, Banner $banner)
    {
        $this->save($request, $banner);

        return redirect()->route('admin.banners.index')->with('success', 'ব্যানার হালনাগাদ হয়েছে।');
    }

    public function destroy(Banner $banner)
    {
        $image = $banner->image;
        $banner->delete();
        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return redirect()->route('admin.banners.index')->with('success', 'ব্যানার মুছে ফেলা হয়েছে।');
    }

    private function save(Request $request, Banner $banner): void
    {
        // only a path on this site ("/products") or a full http(s) address
        $safeLink = function (string $attribute, mixed $value, Closure $fail) {
            $relative = preg_match('#^/(?![/\\\\])[^\s\\\\]*$#u', (string) $value);
            $absolute = preg_match('#^https?://[^\s\\\\]+$#iu', (string) $value);
            if (! $relative && ! $absolute) {
                $fail('লিংক অবশ্যই / দিয়ে শুরু হওয়া পাথ অথবা http(s) ঠিকানা হতে হবে।');
            }
        };

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'highlight' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'button_text' => ['nullable', 'string', 'max:60'],
            'link' => ['nullable', 'string', 'max:255', $safeLink],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ], [], [
            'title' => 'শিরোনাম', 'highlight' => 'বিশেষ লেখা', 'subtitle' => 'উপশিরোনাম', 'button_text' => 'বোতামের লেখা',
            'link' => 'লিংক', 'sort_order' => 'ক্রম', 'image' => 'ছবি',
        ]);

        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');
        unset($data['image'], $data['remove_image']);

        $oldImage = $banner->image;
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('banners', 'public');
        } elseif ($request->boolean('remove_image')) {
            $data['image'] = null;
        }

        $banner->fill($data)->save();

        if ($oldImage && $oldImage !== $banner->image) {
            Storage::disk('public')->delete($oldImage);
        }
    }
}
