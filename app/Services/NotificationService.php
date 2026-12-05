<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotificationService
{
    public function sendPush(User $user, string $title, string $body, array $data = []): void
    {
        $serverKey = config('nearbi.fcm.server_key');
        if (empty($serverKey)) {
            return;
        }

        $tokens = $user->fcmTokens()->pluck('token')->all();
        if (empty($tokens)) {
            return;
        }

        try {
            Http::withToken($serverKey)
                ->timeout(5)
                ->post('https://fcm.googleapis.com/fcm/send', [
                    'registration_ids' => $tokens,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                    ],
                    'data' => $data,
                ]);
        } catch (Throwable $e) {
            Log::warning('FCM push failed: ' . $e->getMessage());
        }
    }
}
