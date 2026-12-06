<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Shop extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'description',
        'logo',
        'cover_image',
        'phone',
        'email',
        'address',
        'city',
        'state',
        'pincode',
        'latitude',
        'longitude',
        'is_verified',
        'views_count',
        'is_active',
        'verification_status',
        'rejection_reason',
        'supports_ordering',
        'barcode_pricing_mode',
        'is_price_compare_subscribed',
        'price_compare_plan',
        'price_compare_subscribed_at',
        'price_compare_expires_at',
        'min_order_amount',
        'opening_time',
        'closing_time',
        'working_days',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_verified' => 'boolean',
            'is_active' => 'boolean',
            'supports_ordering' => 'boolean',
            'is_price_compare_subscribed' => 'boolean',
            'price_compare_subscribed_at' => 'datetime',
            'price_compare_expires_at' => 'datetime',
            'min_order_amount' => 'float',
            'working_days' => 'array',
        ];
    }

    protected $appends = [
        'is_open_now',
        'directions_url',
        'map_url',
    ];

    protected static function booted(): void
    {
        static::creating(function (Shop $shop) {
            if (empty($shop->slug)) {
                $base = Str::slug($shop->name) ?: 'shop';
                $slug = $base;
                $i = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base . '-' . (++$i);
                }
                $shop->slug = $slug;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        if ($field) {
            return $this->where($field, $value)->first();
        }

        return $this->where('slug', $value)->first()
            ?? (is_numeric($value) ? $this->where('id', (int) $value)->first() : null);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(ShopListing::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function uploadJobs(): HasMany
    {
        return $this->hasMany(ProductUploadJob::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(ShopRating::class)->latest();
    }

    public function ads(): HasMany
    {
        return $this->hasMany(Ad::class)->latest();
    }

    public function scopeActiveAndVerified(Builder $query): Builder
    {
        return $query->where('shops.is_active', true)
            ->where('shops.is_verified', true);
    }

    /**
     * Bounding-box prefilter on lat/lng followed by exact Haversine distance in km.
     */
    public function scopeWithinRadius(Builder $query, float $lat, float $lng, float $km): Builder
    {
        $latDelta = $km / 111.045;
        $lngDelta = $km / (111.045 * max(0.01, cos(deg2rad($lat))));

        $minLat = $lat - $latDelta;
        $maxLat = $lat + $latDelta;
        $minLng = $lng - $lngDelta;
        $maxLng = $lng + $lngDelta;

        $haversine = '(6371 * acos(LEAST(1.0, GREATEST(-1.0, '
            . 'cos(radians(?)) * cos(radians(shops.latitude)) '
            . '* cos(radians(shops.longitude) - radians(?)) '
            . '+ sin(radians(?)) * sin(radians(shops.latitude))'
            . '))))';

        return $query
            ->select('shops.*')
            ->selectRaw("{$haversine} AS distance_km", [$lat, $lng, $lat])
            ->whereBetween('shops.latitude', [$minLat, $maxLat])
            ->whereBetween('shops.longitude', [$minLng, $maxLng])
            ->having('distance_km', '<=', $km);
    }

    protected function isOpenNow(): Attribute
    {
        return Attribute::get(function (): bool {
            $tz = config('app.timezone', 'UTC');
            $now = Carbon::now($tz);
            $today = strtolower($now->format('D'));

            $workingDays = $this->working_days ?? [];
            if (!empty($workingDays) && !in_array($today, array_map('strtolower', $workingDays), true)) {
                return false;
            }

            if (empty($this->opening_time) || empty($this->closing_time)) {
                return !empty($workingDays);
            }

            $currentTime = $now->format('H:i:s');
            $open = strlen($this->opening_time) === 5 ? $this->opening_time . ':00' : $this->opening_time;
            $close = strlen($this->closing_time) === 5 ? $this->closing_time . ':00' : $this->closing_time;

            if ($close >= $open) {
                return $currentTime >= $open && $currentTime <= $close;
            }

            // Overnight hours (e.g. 22:00 to 02:00)
            return $currentTime >= $open || $currentTime <= $close;
        });
    }

    protected function directionsUrl(): Attribute
    {
        return Attribute::get(fn (): string => sprintf(
            'https://www.google.com/maps/dir/?api=1&destination=%s,%s',
            $this->latitude,
            $this->longitude
        ));
    }

    protected function mapUrl(): Attribute
    {
        return Attribute::get(fn (): string => sprintf(
            'https://www.google.com/maps/search/?api=1&query=%s,%s',
            $this->latitude,
            $this->longitude
        ));
    }

    public function hasActivePriceCompareSubscription(): bool
    {
        return (bool) $this->is_price_compare_subscribed
            && ($this->price_compare_expires_at === null || $this->price_compare_expires_at->isFuture());
    }
}
