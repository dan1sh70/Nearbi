<?php

namespace App\Jobs;

use App\Models\SearchLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class LogSearchQuery implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public ?int $userId,
        public string $query,
        public float $lat,
        public float $lng,
        public float $radiusKm,
        public int $resultsCount,
    ) {}

    public function handle(): void
    {
        SearchLog::create([
            'user_id' => $this->userId,
            'query' => $this->query,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'radius_km' => $this->radiusKm,
            'results_count' => $this->resultsCount,
            'created_at' => now(),
        ]);
    }
}
