<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class UtmLink extends Model
{
    protected $fillable = [
        'name',
        'destination_path',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
        'clicks',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'clicks' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected function fullUrl(): Attribute
    {
        return Attribute::get(function (): string {
            $base = url($this->destination_path ?: '/');
            $sep = str_contains($base, '?') ? '&' : '?';
            $params = array_filter([
                'utm_source' => $this->utm_source,
                'utm_medium' => $this->utm_medium,
                'utm_campaign' => $this->utm_campaign,
                'utm_term' => $this->utm_term,
                'utm_content' => $this->utm_content,
            ], fn ($v) => filled($v));

            return $base . $sep . http_build_query($params);
        });
    }
}
