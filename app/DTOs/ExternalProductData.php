<?php

namespace App\DTOs;

readonly class ExternalProductData
{
    public function __construct(
        public string $barcode,
        public string $name,
        public ?string $brand,
        public ?string $unit,
        public array $tags,
        public ?string $description,
        public ?string $imageUrl,
        public array $nutriments,
        public string $source,
        public bool $needsReview,
        public array $meta,
    ) {}

    public function toArray(): array
    {
        return [
            'barcode' => $this->barcode,
            'name' => $this->name,
            'brand' => $this->brand,
            'unit' => $this->unit,
            'tags' => $this->tags,
            'description' => $this->description,
            'image_url' => $this->imageUrl,
            'nutriments' => $this->nutriments,
            'source' => $this->source,
            'needs_review' => $this->needsReview,
            'meta' => $this->meta,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            barcode: (string) ($data['barcode'] ?? ''),
            name: (string) ($data['name'] ?? 'Unnamed product'),
            brand: $data['brand'] ?? null,
            unit: $data['unit'] ?? null,
            tags: is_array($data['tags'] ?? null) ? $data['tags'] : [],
            description: $data['description'] ?? null,
            imageUrl: $data['image_url'] ?? null,
            nutriments: is_array($data['nutriments'] ?? null) ? $data['nutriments'] : [],
            source: (string) ($data['source'] ?? 'openfoodfacts'),
            needsReview: (bool) ($data['needs_review'] ?? false),
            meta: is_array($data['meta'] ?? null) ? $data['meta'] : [],
        );
    }
}
