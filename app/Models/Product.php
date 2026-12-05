<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Scout\Searchable;

class Product extends Model
{
    use HasFactory, Searchable;

    protected $fillable = [
        'category_id',
        'brand_id',
        'name',
        'slug',
        'description',
        'unit',
        'barcode',
        'images',
        'tags',
        'is_active',
        'is_verified',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'images' => 'array',
            'tags' => 'array',
            'is_active' => 'boolean',
            'is_verified' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(ShopListing::class);
    }

    public function shouldBeSearchable(): bool
    {
        return (bool) $this->is_active;
    }

    public function toSearchableArray(): array
    {
        $this->loadMissing(['brand', 'category']);

        return [
            'id' => (int) $this->id,
            'name' => $this->name,
            'brand' => $this->brand?->name,
            'category' => $this->category?->name,
            'category_id' => (int) $this->category_id,
            'brand_id' => $this->brand_id ? (int) $this->brand_id : null,
            'barcode' => $this->barcode,
            'tags' => $this->tags ?? [],
            'description' => $this->description,
            'is_active' => (bool) $this->is_active,
            'is_verified' => (bool) $this->is_verified,
            'created_by' => $this->created_by ? (int) $this->created_by : null,
        ];
    }
}
