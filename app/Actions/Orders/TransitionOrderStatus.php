<?php

namespace App\Actions\Orders;

use App\Activity\ActivityLogger;
use App\Enums\OrderStatus;
use App\Jobs\Marketing\SendMetaConversion;
use App\Models\MarketingEvent;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final class TransitionOrderStatus
{
    public function transition(Order $order, OrderStatus $to, User $actor, ?string $note = null, bool $corrective = false): Order
    {
        $dispatchPurchase = false;

        $updated = DB::transaction(function () use ($order, $to, $actor, $note, $corrective, &$dispatchPurchase): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();
            $from = $locked->status;

            if ($corrective) {
                if (! $actor->can('orders.correct')) {
                    abort(403);
                }

                if (blank($note)) {
                    throw ValidationException::withMessages([
                        'note' => __('orders.validation.corrective_note'),
                    ]);
                }

                if ($to === $from) {
                    throw ValidationException::withMessages([
                        'status' => __('orders.validation.status'),
                    ]);
                }
            } else {
                if (! $actor->can('orders.update')) {
                    abort(403);
                }

                if (! $from->allows($to)) {
                    throw ValidationException::withMessages([
                        'status' => __('orders.validation.status'),
                    ]);
                }
            }

            $locked->status = $to;
            $this->stamp($locked, $to);
            $locked->save();

            $locked->histories()->create([
                'from_status' => $from,
                'to_status' => $to,
                'user_id' => $actor->id,
                'note' => filled($note) ? $note : null,
                'created_at' => now(),
            ]);

            $dispatchPurchase = $this->recordPurchase($locked, $to);

            ActivityLogger::record($actor, 'orders', $corrective ? 'orders.corrected' : 'orders.status_changed', $locked, [
                'from' => $from->value,
                'to' => $to->value,
            ]);

            return $locked->refresh();
        });

        if ($dispatchPurchase) {
            $this->dispatchPurchase($updated);
        }

        return $updated;
    }

    public function addNote(Order $order, User $actor, string $note): Order
    {
        if (! $actor->can('orders.update')) {
            abort(403);
        }

        if (blank($note)) {
            throw ValidationException::withMessages([
                'note' => __('orders.validation.note'),
            ]);
        }

        return DB::transaction(function () use ($order, $actor, $note): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();

            $locked->histories()->create([
                'from_status' => $locked->status,
                'to_status' => $locked->status,
                'user_id' => $actor->id,
                'note' => $note,
                'created_at' => now(),
            ]);

            ActivityLogger::record($actor, 'orders', 'orders.note_added', $locked, []);

            return $locked;
        });
    }

    private function stamp(Order $order, OrderStatus $to): void
    {
        $column = match ($to) {
            OrderStatus::Confirmed => 'confirmed_at',
            OrderStatus::Preparing => 'preparing_at',
            OrderStatus::Shipped => 'shipped_at',
            OrderStatus::Delivered => 'delivered_at',
            OrderStatus::Cancelled => 'cancelled_at',
            OrderStatus::PendingConfirmation => null,
        };

        if ($column !== null && $order->{$column} === null) {
            $order->{$column} = now();
        }
    }

    private function recordPurchase(Order $order, OrderStatus $to): bool
    {
        $configured = (string) config('marketing.purchase_status', 'delivered');

        if ($configured === OrderStatus::PendingConfirmation->value || $to->value !== $configured) {
            return false;
        }

        $event = MarketingEvent::query()->firstOrCreate(
            [
                'order_id' => $order->id,
                'event_name' => 'Purchase',
            ],
            [
                'event_id' => 'Purchase:'.$order->reference,
                'status' => 'pending',
                'payload' => [
                    'currency' => 'DZD',
                    'value' => (string) $order->total,
                    'order_reference' => $order->reference,
                ],
            ],
        );

        return $event->wasRecentlyCreated;
    }

    private function dispatchPurchase(Order $order): void
    {
        try {
            $event = $order->marketingEvents()->where('event_name', 'Purchase')->first();

            if ($event !== null) {
                SendMetaConversion::dispatch($event->id);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
