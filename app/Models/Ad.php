<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ad extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_id',
        'title',
        'subtitle',
        'image_url',
        'target_url',
        'destination_type',
        'placement',
        'start_date',
        'end_date',
        'target_location',
        'target_age_group',
        'target_religion',
        'badge_text',
        'sort_order',
        'is_active',
        'clicks',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'clicks' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
