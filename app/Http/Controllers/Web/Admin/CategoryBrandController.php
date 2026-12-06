<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Brand;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryBrandController extends Controller
{
    use ApiResponse;
    public function index(): View
    {
        $categories = Category::with('children')->whereNull('parent_id')->orderBy('sort_order')->get();
        $brands = Brand::orderBy('name')->get();

        return view('admin.categories.index', compact('categories', 'brands'));
    }

    public function storeCategory(Request $request): JsonResponse|RedirectResponse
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

        $category = Category::create([...$data, 'slug' => $slug]);

        return $this->successResponse($request, __('messages.admin.category_created', ['name' => $category->name]), [
            'category' => $category,
        ], 201);
    }

    public function destroyCategory(Request $request, Category $category): JsonResponse|RedirectResponse
    {
        $id = $category->id;
        $name = $category->name;
        $category->delete();

        return $this->successResponse($request, __('messages.admin.category_deleted', ['name' => $name]), ['id' => $id]);
    }

    public function storeBrand(Request $request): JsonResponse|RedirectResponse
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

        $brand = Brand::create(['name' => $data['name'], 'slug' => $slug]);

        return $this->successResponse($request, __('messages.admin.brand_created', ['name' => $brand->name]), [
            'brand' => $brand,
        ], 201);
    }

    public function destroyBrand(Request $request, Brand $brand): JsonResponse|RedirectResponse
    {
        $id = $brand->id;
        $name = $brand->name;
        $brand->delete();

        return $this->successResponse($request, __('messages.admin.brand_deleted', ['name' => $name]), ['id' => $id]);
    }
}
