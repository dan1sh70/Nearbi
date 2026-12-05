<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Http;

class BarcodeLookupService
{
    public function lookup(string $barcode): array
    {
        $code = trim($barcode);
        if ($code === '') {
            return ['found' => false, 'message' => 'Please enter a valid barcode.'];
        }

        $local = Product::with(['brand', 'category'])
            ->where('barcode', $code)
            ->first();

        if ($local) {
            return [
                'found' => true,
                'source' => 'Local Catalogue',
                'product_id' => $local->id,
                'barcode' => $code,
                'name' => $local->name,
                'brand' => $local->brand?->name,
                'category' => $local->category?->name,
                'unit' => $local->unit,
                'description' => $local->description,
                'image' => $local->images[0] ?? null,
            ];
        }

        // 1. Open Food Facts / Open Beauty Facts / Open Products Facts (Free, no key required)
        $openFactBases = [
            'Open Food Facts' => 'https://world.openfoodfacts.org/api/v2/product/',
            'Open Beauty Facts' => 'https://world.openbeautyfacts.org/api/v2/product/',
            'Open Products Facts' => 'https://world.openproductsfacts.org/api/v2/product/',
        ];

        foreach ($openFactBases as $source => $baseUrl) {
            try {
                $res = Http::timeout(5)
                    ->withHeaders(['User-Agent' => 'NearbiMarketplace/1.0'])
                    ->get($baseUrl . urlencode($code) . '.json');

                if ($res->ok() && (int) $res->json('status') === 1) {
                    $p = $res->json('product', []);
                    $name = trim((string) ($p['product_name'] ?? $p['product_name_en'] ?? ''));
                    if ($name !== '') {
                        return [
                            'found' => true,
                            'source' => $source,
                            'product_id' => null,
                            'barcode' => $code,
                            'name' => $name,
                            'brand' => trim((string) ($p['brands'] ?? '')) ?: null,
                            'category' => trim((string) explode(',', (string) ($p['categories'] ?? ''))[0]) ?: null,
                            'unit' => trim((string) ($p['quantity'] ?? '')) ?: null,
                            'description' => trim((string) ($p['generic_name'] ?? $p['ingredients_text'] ?? '')) ?: null,
                            'image' => $p['image_front_url'] ?? $p['image_url'] ?? null,
                        ];
                    }
                }
            } catch (\Throwable) {
                // Fall through to next provider
            }
        }

        // 2. UPCitemdb Free Trial API fallback
        try {
            $res = Http::timeout(5)->get('https://api.upcitemdb.com/prod/trial/lookup', ['upc' => $code]);
            if ($res->ok() && ! empty($res->json('items.0'))) {
                $item = $res->json('items.0');
                $name = trim((string) ($item['title'] ?? ''));
                if ($name !== '') {
                    return [
                        'found' => true,
                        'source' => 'UPCitemdb',
                        'product_id' => null,
                        'barcode' => $code,
                        'name' => $name,
                        'brand' => trim((string) ($item['brand'] ?? '')) ?: null,
                        'category' => trim((string) ($item['category'] ?? '')) ?: null,
                        'unit' => trim((string) ($item['size'] ?? '')) ?: null,
                        'description' => trim((string) ($item['description'] ?? '')) ?: null,
                        'image' => $item['images'][0] ?? null,
                    ];
                }
            }
        } catch (\Throwable) {
            // Ignore network failures
        }

        return [
            'found' => false,
            'barcode' => $code,
            'message' => 'Product not found in external barcode databases. You can still enter details manually.',
        ];
    }
}
