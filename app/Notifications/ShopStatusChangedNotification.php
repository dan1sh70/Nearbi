<?php

namespace App\Notifications;

use App\Models\Shop;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ShopStatusChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Shop $shop,
        public string $status,
        public ?string $reason = null,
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
            'status' => $this->status,
            'reason' => $this->reason,
            'message' => $this->status === 'approved'
                ? "Your shop \"{$this->shop->name}\" has been approved!"
                : "Your shop \"{$this->shop->name}\" was rejected: {$this->reason}",
        ];
    }
}
