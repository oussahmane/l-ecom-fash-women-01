<?php

namespace App\Notifications;

use App\Filament\Resources\Orders\OrderResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class NewOrderAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $orderId, public string $reference) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, string>
     */
    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return FilamentNotification::make()
            ->title(__('admin.notifications.new_order', ['reference' => $this->reference]))
            ->actions([
                Action::make('open')
                    ->label(__('admin.orders.singular'))
                    ->url(OrderResource::getUrl('view', ['record' => $this->orderId])),
            ])
            ->getDatabaseMessage();
    }
}
