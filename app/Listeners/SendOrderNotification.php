<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Events\OrderStatusUpdated;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\OrderStatusChangedNotification;
use App\Services\NotificationService;

class SendOrderNotification
{
    public function __construct(private NotificationService $notificationService) {}

    public function handleOrderPlaced(OrderPlaced $event): void
    {
        $order = $event->order->loadMissing('shop.user');
        $shopkeeper = $order->shop?->user;

        if ($shopkeeper) {
            $shopkeeper->notify(new OrderPlacedNotification($order));
            $this->notificationService->sendPush(
                $shopkeeper,
                'New Order Received',
                "Order #{$order->order_number} for ₹{$order->total_amount}",
                ['type' => 'order_placed', 'order_id' => $order->id]
            );
        }
    }

    public function handleOrderStatusUpdated(OrderStatusUpdated $event): void
    {
        $order = $event->order->loadMissing(['customer', 'shop.user']);

        if ($event->newStatus === 'cancelled') {
            $shopkeeper = $order->shop?->user;
            if ($shopkeeper) {
                $shopkeeper->notify(new OrderStatusChangedNotification($order, $event->newStatus));
                $this->notificationService->sendPush(
                    $shopkeeper,
                    'Order Cancelled',
                    "Order #{$order->order_number} was cancelled by the customer.",
                    ['type' => 'order_status', 'order_id' => $order->id, 'status' => $event->newStatus]
                );
            }

            return;
        }

        $customer = $order->customer;
        if ($customer) {
            $customer->notify(new OrderStatusChangedNotification($order, $event->newStatus));
            $this->notificationService->sendPush(
                $customer,
                'Order Update',
                "Your order #{$order->order_number} is now {$event->newStatus}.",
                ['type' => 'order_status', 'order_id' => $order->id, 'status' => $event->newStatus]
            );
        }
    }

    public function subscribe($events): array
    {
        return [
            OrderPlaced::class => 'handleOrderPlaced',
            OrderStatusUpdated::class => 'handleOrderStatusUpdated',
        ];
    }
}
