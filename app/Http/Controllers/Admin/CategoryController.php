<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::query()
            ->withCount('products')
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('slug', 'like', "%{$term}%")))
            ->when($request->query('status'), fn ($q, $status) => $q->where('is_active', $status === 'active'))
            ->orderBy('sort_order')->orderBy('name')
            ->paginate(15)->withQueryString();

        // read-only counts for the summary tiles
        $stats = [
            'total' => Category::count(),
            'active' => Category::where('is_active', true)->count(),
            'products' => Product::count(),
        ];

        return view('admin.categories.index', compact('categories', 'stats'));
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => new Category(['emoji' => '🥬', 'color' => '#e4f0e0', 'sort_order' => 0, 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $this->save($request, new Category);

        return redirect()->route('admin.categories.index')->with('success', 'ক্যাটাগরি যোগ করা হয়েছে।');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $this->save($request, $category);

        return redirect()->route('admin.categories.index')->with('success', 'ক্যাটাগরি হালনাগাদ হয়েছে।');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return back()->with('error', 'এই ক্যাটাগরিতে পণ্য আছে, তাই মুছে ফেলা যাবে না। আগে পণ্যগুলো সরান অথবা ক্যাটাগরিটি নিষ্ক্রিয় করুন।');
        }

        $image = $category->image;
        $category->delete();
        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return redirect()->route('admin.categories.index')->with('success', 'ক্যাটাগরি মুছে ফেলা হয়েছে।');
    }

    private function save(Request $request, Category $category): void
    {
        if ($request->filled('slug')) {
            $request->merge(['slug' => Str::slug((string) $request->input('slug'))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:180', Rule::unique('categories', 'slug')->ignore($category->id)],
            'emoji' => ['nullable', 'string', 'max:16'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ], [], [
            'name' => 'নাম', 'slug' => 'স্লাগ', 'emoji' => 'ইমোজি', 'color' => 'রং',
            'description' => 'বিবরণ', 'sort_order' => 'ক্রম', 'image' => 'ছবি',
        ]);

        $data['slug'] = ($data['slug'] ?? null) ?: ($category->slug ?: $this->uniqueSlug($data['name']));
        $data['emoji'] = ($data['emoji'] ?? null) ?: '🥬';
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');
        unset($data['image'], $data['remove_image']);

        $oldImage = $category->image;
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('categories', 'public');
        } elseif ($request->boolean('remove_image')) {
            $data['image'] = null;
        }

        $category->fill($data)->save();

        if ($oldImage && $oldImage !== $category->image) {
            Storage::disk('public')->delete($oldImage);
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 150, '') ?: 'category-'.Str::lower(Str::random(6));
        $slug = $base;
        for ($i = 2; Category::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
