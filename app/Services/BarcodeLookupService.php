<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Cache;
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

        return Cache::remember("barcode_lookup_ext_{$code}", 3600, function () use ($code): array {
            try {
                $barcodeLookupKey = config('nearbi.barcode.barcodelookup_key');
                $responses = Http::pool(function (Pool $pool) use ($code, $barcodeLookupKey) {
                    $requests = [
                        $pool->as('off_in')->timeout(2.5)->withHeaders(['User-Agent' => 'NearbiMarketplace/1.0'])
                            ->get('https://in.openfoodfacts.org/api/v2/product/' . urlencode($code) . '.json'),
                        $pool->as('off')->timeout(2.5)->withHeaders(['User-Agent' => 'NearbiMarketplace/1.0'])
                            ->get('https://world.openfoodfacts.org/api/v2/product/' . urlencode($code) . '.json'),
                        $pool->as('obf')->timeout(2.5)->withHeaders(['User-Agent' => 'NearbiMarketplace/1.0'])
                            ->get('https://world.openbeautyfacts.org/api/v2/product/' . urlencode($code) . '.json'),
                        $pool->as('opf')->timeout(2.5)->withHeaders(['User-Agent' => 'NearbiMarketplace/1.0'])
                            ->get('https://world.openproductsfacts.org/api/v2/product/' . urlencode($code) . '.json'),
                        $pool->as('opff')->timeout(2.5)->withHeaders(['User-Agent' => 'NearbiMarketplace/1.0'])
                            ->get('https://world.openpetfoodfacts.org/api/v2/product/' . urlencode($code) . '.json'),
                        $pool->as('upc')->timeout(2.5)
                            ->get('https://api.upcitemdb.com/prod/trial/lookup', ['upc' => $code]),
                    ];

                    if (filled($barcodeLookupKey)) {
                        $requests[] = $pool->as('bl')->timeout(2.5)
                            ->get('https://api.barcodelookup.com/v3/products', [
                                'barcode' => $code,
                                'key' => $barcodeLookupKey,
                            ]);
                    }

                    return $requests;
                });

                $openFactSources = [
                    'off_in' => 'Open Food Facts India',
                    'off' => 'Open Food Facts',
                    'obf' => 'Open Beauty Facts',
                    'opf' => 'Open Products Facts',
                    'opff' => 'Open Pet Food Facts',
                ];

                foreach ($openFactSources as $key => $source) {
                    $res = $responses[$key] ?? null;
                    if ($res instanceof \Illuminate\Http\Client\Response && $res->ok() && (int) $res->json('status') === 1) {
                        $p = $res->json('product', []);
                        $name = trim((string) ($p['product_name'] ?? $p['product_name_en'] ?? ''));
                        $rawCat = (string) explode(',', (string) ($p['categories'] ?? ''))[0];
                        $cleanCat = trim(preg_replace('/^[a-z]{2}:/i', '', trim($rawCat)));
                        if ($name !== '') {
                            return [
                                'found' => true,
                                'source' => $source,
                                'product_id' => null,
                                'barcode' => $code,
                                'name' => $name,
                                'brand' => trim((string) ($p['brands'] ?? '')) ?: null,
                                'category' => $cleanCat ?: null,
                                'unit' => trim((string) ($p['quantity'] ?? '')) ?: null,
                                'description' => trim((string) ($p['generic_name'] ?? $p['ingredients_text'] ?? '')) ?: null,
                                'image' => $p['image_front_url'] ?? $p['image_url'] ?? null,
                            ];
                        }
                    }
                }

                $blRes = $responses['bl'] ?? null;
                if ($blRes instanceof \Illuminate\Http\Client\Response && $blRes->ok() && ! empty($blRes->json('products.0'))) {
                    $item = $blRes->json('products.0');
                    $name = trim((string) ($item['title'] ?? $item['product_name'] ?? ''));
                    if ($name !== '') {
                        return [
                            'found' => true,
                            'source' => 'Barcode Lookup',
                            'product_id' => null,
                            'barcode' => $code,
                            'name' => $name,
                            'brand' => trim((string) ($item['brand'] ?? $item['manufacturer'] ?? '')) ?: null,
                            'category' => trim((string) ($item['category'] ?? '')) ?: null,
                            'unit' => trim((string) ($item['size'] ?? '')) ?: null,
                            'description' => trim((string) ($item['description'] ?? '')) ?: null,
                            'image' => $item['images'][0] ?? null,
                        ];
                    }
                }

                $upcRes = $responses['upc'] ?? null;
                if ($upcRes instanceof \Illuminate\Http\Client\Response && $upcRes->ok() && ! empty($upcRes->json('items.0'))) {
                    $item = $upcRes->json('items.0');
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
                // Fall back cleanly to manual entry
            }

            $regionHint = str_starts_with($code, '890') ? ' (India GS1-890)' : '';

            return [
                'found' => false,
                'barcode' => $code,
                'message' => "Barcode {$code}{$regionHint} was not found in global databases. Enter the product details & optional photo once below — future scans will load it instantly from Nearbi!",
            ];
        });
    }
}
