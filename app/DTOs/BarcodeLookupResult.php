<?php

namespace App\DTOs;

use App\Models\Product;

readonly class BarcodeLookupResult
{
    public function __construct(
        public string $status,
        public ?string $source = null,
        public ?ExternalProductData $data = null,
        public ?string $message = null,
        public ?Product $product = null,
        public ?string $error = null,
    ) {}

    public static function foundLocal(Product $product): self
    {
        return new self(
            status: 'found',
            source: 'nearbi',
            product: $product,
        );
    }

    public static function foundExternal(ExternalProductData $data, string $source): self
    {
        return new self(
            status: 'found',
            source: $source,
            data: $data,
        );
    }

    public static function notFound(?string $message = null): self
    {
        return new self(
            status: 'not_found',
            message: $message ?? 'Product not found. You can create a new one.',
        );
    }

    public static function error(string $message = 'Product lookup is temporarily unavailable. You can enter details manually.', string $error = 'service_unavailable'): self
    {
        return new self(
            status: 'error',
            message: $message,
            error: $error,
        );
    }
}
