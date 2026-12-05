<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryBrandController extends Controller
{
    public function index(): View
    {
        $categories = Category::with('children')->whereNull('parent_id')->orderBy('sort_order')->get();
        $brands = Brand::orderBy('name')->get();

        return view('admin.categories.index', compact('categories', 'brands'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'image' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $base = Str::slug($data['name']);
        $slug = $base;
        $i = 1;
        while (Category::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        Category::create([...$data, 'slug' => $slug]);

        return back()->with('success', 'Category created.');
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    public function storeBrand(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $base = Str::slug($data['name']);
        $slug = $base;
        $i = 1;
        while (Brand::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        Brand::create(['name' => $data['name'], 'slug' => $slug]);

        return back()->with('success', 'Brand created.');
    }

    public function destroyBrand(Brand $brand): RedirectResponse
    {
        $brand->delete();

        return back()->with('success', 'Brand deleted.');
    }
}
