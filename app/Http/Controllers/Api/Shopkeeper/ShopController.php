<?php

namespace App\Http\Controllers\Api\Shopkeeper;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\CreateShopRequest;
use App\Http\Requests\Shop\UpdateShopHoursRequest;
use App\Http\Requests\Shop\UpdateShopRequest;
use App\Http\Resources\ShopResource;
use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ShopController extends Controller
{
    public function store(CreateShopRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->shop()->exists()) {
            return response()->json([
                'message' => 'You already have a registered shop.',
            ], 422);
        }

        $data = $request->validated();
        $baseSlug = Str::slug($data['name']);
        $slug = $baseSlug;
        $counter = 1;
        while (Shop::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $shop = Shop::create([
            ...$data,
            'user_id' => $user->id,
            'slug' => $slug,
            'is_verified' => false,
            'is_active' => false,
            'verification_status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Shop created and submitted for admin verification.',
            'shop' => new ShopResource($shop),
        ], 201);
    }

    public function show(Request $request): JsonResponse
    {
        $shop = $request->user()->shop;
        if (! $shop) {
            return response()->json([
                'message' => 'You have not created a shop yet.',
            ], 404);
        }

        return response()->json([
            'shop' => new ShopResource($shop),
        ]);
    }

    public function update(UpdateShopRequest $request): JsonResponse
    {
        $shop = $request->user()->shop;
        if (! $shop) {
            return response()->json([
                'message' => 'You have not created a shop yet.',
            ], 404);
        }

        $shop->update($request->validated());

        return response()->json([
            'message' => 'Shop updated successfully.',
            'shop' => new ShopResource($shop->fresh()),
        ]);
    }

    public function updateHours(UpdateShopHoursRequest $request): JsonResponse
    {
        $shop = $request->user()->shop;
        if (! $shop) {
            return response()->json([
                'message' => 'You have not created a shop yet.',
            ], 404);
        }

        $data = $request->validated();
        $shop->update([
            'opening_time' => $data['opening_time'] . ':00',
            'closing_time' => $data['closing_time'] . ':00',
            'working_days' => $data['working_days'],
        ]);

        return response()->json([
            'message' => 'Shop hours updated.',
            'shop' => new ShopResource($shop->fresh()),
        ]);
    }
}
