<?php

namespace App\Http\Controllers\Api\Shopkeeper;

use App\Http\Controllers\Controller;
use App\Http\Requests\Upload\BarcodeLookupRequest;
use App\Http\Requests\Upload\CsvUploadRequest;
use App\Http\Requests\Upload\ImageScanRequest;
use App\Http\Requests\Upload\ProposeProductRequest;
use App\Http\Resources\ProductResource;
use App\Jobs\SyncProductToSearch;
use App\Models\Product;
use App\Models\ProductUploadJob;
use App\Models\ShopListing;
use App\Services\CatalogueService;
use App\Services\SearchService;
use App\Services\UploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class UploadController extends Controller
{
    public function __construct(
        private UploadService $uploadService,
        private SearchService $searchService,
        private CatalogueService $catalogueService,
    ) {}

    public function barcode(BarcodeLookupRequest $request): JsonResponse
    {
        $result = $this->catalogueService->findByBarcode($request->validated('barcode'));

        if ($result->status === 'error') {
            return response()->json([
                'message' => 'Product lookup is temporarily unavailable. You can enter details manually.',
                'lookup_attempts' => $result->lookupAttempts,
            ], 503);
        }

        if ($result->status === 'not_found') {
            return response()->json([
                'message' => 'Product not found. You can create a new one.',
                'lookup_attempts' => $result->lookupAttempts,
            ], 404);
        }

        $shopId = $request->user()?->shop?->id;

        if ($result->product !== null) {
            $alreadyListed = $shopId
                ? ShopListing::where('shop_id', $shopId)->where('product_id', $result->product->id)->exists()
                : false;

            return response()->json([
                'source' => 'nearbi',
                'product' => new ProductResource($result->product),
                'needs_review' => (bool) ($result->product->meta['needs_review'] ?? ! $result->product->is_verified),
                'already_listed' => $alreadyListed,
                'lookup_attempts' => $result->lookupAttempts,
            ]);
        }

        $ext = $result->data;
        [, $categoryNeedsReview] = $this->catalogueService->resolveCategoryFromTags($ext->tags);

        return response()->json([
            'source' => $result->source,
            'product' => $ext->toArray(),
            'needs_review' => $ext->needsReview || $categoryNeedsReview,
            'already_listed' => false,
            'lookup_attempts' => $result->lookupAttempts,
        ]);
    }

    public function confirmBarcode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'barcode' => ['required', 'string', 'max:20'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
        ]);

        $shop = $request->user()->shop;
        $result = $this->catalogueService->findByBarcode($data['barcode']);

        if ($result->status !== 'found') {
            return response()->json(['message' => 'Product not found. You can create a new one.'], 404);
        }

        $product = $result->product
            ?? $this->catalogueService->createFromExternalData($result->data, $request->user()->id);

        $listing = ShopListing::updateOrCreate(
            ['shop_id' => $shop->id, 'product_id' => $product->id],
            [
                'price' => $data['price'],
                'discount_type' => 'none',
                'discount_value' => 0,
                'stock_quantity' => $data['stock_quantity'],
                'stock_status' => $data['stock_quantity'] > 0 ? 'in_stock' : 'out_of_stock',
                'is_active' => true,
                'last_confirmed_at' => now(),
            ]
        );

        SyncProductToSearch::dispatch($product->id);

        return response()->json([
            'product' => new ProductResource($product->load(['brand', 'category'])),
            'listing' => $listing,
        ], 201);
    }

    public function csv(CsvUploadRequest $request): JsonResponse
    {
        $shop = $request->user()->shop;
        $job = $this->uploadService->queueSpreadsheetImport($shop, $request->file('file'));

        return response()->json([
            'message' => 'Upload queued for processing.',
            'job' => $job,
        ], 202);
    }

    public function imageScan(ImageScanRequest $request): JsonResponse
    {
        try {
            $suggestions = $this->uploadService->scanImage($request->file('image'));

            return response()->json([
                'suggestions' => $suggestions,
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => (object) [],
            ], 503);
        }
    }

    public function jobs(Request $request): JsonResponse
    {
        $jobs = $request->user()->shop->uploadJobs()->latest()->paginate(20);

        return response()->json($jobs);
    }

    public function showJob(Request $request, ProductUploadJob $job): JsonResponse
    {
        if ($job->shop_id !== $request->user()->shop->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json(['job' => $job]);
    }

    public function catalogueSearch(Request $request): JsonResponse
    {
        $request->validate(['q' => ['required', 'string', 'min:1', 'max:200']]);
        $userId = $request->user()->id;

        $products = $this->searchService->searchProducts($request->query('q'), [], 30)
            ->filter(fn (Product $p) => $p->is_verified || (int) $p->created_by === (int) $userId)
            ->values();

        return response()->json([
            'data' => ProductResource::collection($products),
        ]);
    }

    public function proposeProduct(ProposeProductRequest $request): JsonResponse
    {
        $data = $request->validated();
        $baseSlug = Str::slug($data['name'] . ' ' . ($data['unit'] ?? ''));
        $slug = $baseSlug ?: Str::random(8);
        $counter = 1;
        while (Product::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $product = Product::withoutSyncingToSearch(fn () => Product::create([
            'category_id' => $data['category_id'],
            'brand_id' => $data['brand_id'] ?? null,
            'name' => $data['name'],
            'slug' => $slug,
            'unit' => $data['unit'] ?? null,
            'barcode' => $data['barcode'] ?? null,
            'description' => $data['description'] ?? null,
            'tags' => $data['tags'] ?? [],
            'is_active' => true,
            'is_verified' => false,
            'created_by' => $request->user()->id,
        ]));

        SyncProductToSearch::dispatch($product->id);

        return response()->json([
            'message' => 'Product proposed and pending admin verification.',
            'product' => new ProductResource($product->load(['brand', 'category'])),
        ], 201);
    }
}
