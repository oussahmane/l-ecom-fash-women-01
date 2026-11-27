<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPlaced extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order->loadMissing('item');

        return (new MailMessage)
            ->subject(__('orders.mail.subject', ['reference' => $order->reference]))
            ->line(__('orders.mail.intro', ['reference' => $order->reference]))
            ->line($order->item?->product_name.' · '.$order->item?->size.' · '.$order->item?->color_label)
            ->line(__('orders.mail.phone', ['phone' => $order->customer_phone]))
            ->line(__('orders.mail.total', ['total' => $order->total.' '.$order->currency]));
    }
}
