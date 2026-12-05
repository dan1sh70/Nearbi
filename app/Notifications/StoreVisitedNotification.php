<?php

namespace App\Notifications;

use App\Models\Shop;
use Illuminate\Notifications\Notification;

class StoreVisitedNotification extends Notification
{
    public function __construct(
        public readonly Shop $shop,
        public readonly string $visitorName,
        public readonly ?string $locationLabel = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'shop_id' => $this->shop->id,
            'shop_name' => $this->shop->name,
            'visitor_name' => $this->visitorName,
            'location_label' => $this->locationLabel,
            'message' => "{$this->visitorName} visited your online store",
        ];
    }
}
