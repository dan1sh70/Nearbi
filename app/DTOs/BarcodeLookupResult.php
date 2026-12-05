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
        public array $lookupAttempts = [],
    ) {}

    public static function foundLocal(Product $product, array $lookupAttempts = []): self
    {
        return new self(
            status: 'found',
            source: 'nearbi',
            product: $product,
            lookupAttempts: $lookupAttempts,
        );
    }

    public static function foundExternal(ExternalProductData $data, string $source, array $lookupAttempts = []): self
    {
        return new self(
            status: 'found',
            source: $source,
            data: $data,
            lookupAttempts: $lookupAttempts,
        );
    }

    public static function notFound(?string $message = null, array $lookupAttempts = []): self
    {
        return new self(
            status: 'not_found',
            message: $message ?? 'Product not found. You can create a new one.',
            lookupAttempts: $lookupAttempts,
        );
    }

    public static function error(
        string $message = 'Product lookup is temporarily unavailable. You can enter details manually.',
        string $error = 'service_unavailable',
        array $lookupAttempts = [],
    ): self {
        return new self(
            status: 'error',
            message: $message,
            error: $error,
            lookupAttempts: $lookupAttempts,
        );
    }

    public function withAttempts(array $attempts): self
    {
        return new self(
            status: $this->status,
            source: $this->source,
            data: $this->data,
            message: $this->message,
            product: $this->product,
            error: $this->error,
            lookupAttempts: $attempts,
        );
    }
}
