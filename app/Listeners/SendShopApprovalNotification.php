<?php

namespace App\Listeners;

use App\Events\ShopStatusChanged;
use App\Notifications\ShopStatusChangedNotification;
use App\Services\NotificationService;

class SendShopApprovalNotification
{
    public function __construct(private NotificationService $notificationService) {}

    public function handle(ShopStatusChanged $event): void
    {
        $owner = $event->shop->user;
        if (! $owner) {
            return;
        }

        $owner->notify(new ShopStatusChangedNotification($event->shop, $event->status, $event->reason));

        $title = $event->status === 'approved' ? 'Shop Approved' : 'Shop Rejected';
        $body = $event->status === 'approved'
            ? "Your shop \"{$event->shop->name}\" is now live on Nearbi."
            : "Your shop \"{$event->shop->name}\" was rejected. Reason: {$event->reason}";

        $this->notificationService->sendPush($owner, $title, $body, [
            'type' => 'shop_status_changed',
            'shop_id' => $event->shop->id,
            'status' => $event->status,
        ]);
    }
}
