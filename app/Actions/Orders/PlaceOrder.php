<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Jobs\Marketing\SendMetaConversion;
use App\Models\Commune;
use App\Models\Customer;
use App\Models\MarketingEvent;
use App\Models\Order;
use App\Models\OrderCounter;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Wilaya;
use App\Models\User;
use App\Notifications\NewOrderAlert;
use App\Notifications\OrderPlaced;
use App\Orders\OrderDraft;
use App\Support\AlgerianMobile;
use App\Support\Money;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final class PlaceOrder
{
    public function handle(OrderDraft $draft): Order
    {
        $this->guardHoneypot($draft);

        $existing = Order::query()->where('idempotency_key', $draft->idempotencyKey)->first();

        if ($existing !== null) {
            return $existing;
        }

        $phone = $this->validatedPhone($draft);
        $this->consumeRateLimits($draft->ip, $phone);

        $created = false;

        try {
            $order = DB::transaction(function () use ($draft, $phone, &$created): Order {
            $replay = Order::query()->where('idempotency_key', $draft->idempotencyKey)->lockForUpdate()->first();

            if ($replay !== null) {
                return $replay;
            }

            $product = Product::query()->whereKey($draft->productId)->lockForUpdate()->first();
            $variant = ProductVariant::query()->whereKey($draft->variantId)->lockForUpdate()->first();
            $wilaya = Wilaya::query()->whereKey($draft->wilayaId)->lockForUpdate()->first();

            $this->guardCatalog($product, $variant, $draft);
            $this->guardDelivery($wilaya, $draft);

            $customer = $this->customer($draft, $phone, $wilaya);

            $duplicate = $this->recentDuplicate($phone, $variant, $draft->quantity);

            if ($duplicate !== null) {
                return $duplicate;
            }

            $quantity = $draft->quantity;
            $max = (int) config('commerce.max_quantity', 5);

            if ($quantity < 1 || $quantity > $max) {
                throw ValidationException::withMessages([
                    'quantity' => __('orders.validation.quantity', ['max' => $max]),
                ]);
            }

            $unit = (string) $variant->price;
            $subtotal = Money::multiply($unit, $quantity);
            $fee = (string) $wilaya->delivery_fee;
            $total = Money::add($subtotal, $fee);
            $locale = in_array($draft->locale, ['fr', 'ar'], true) ? $draft->locale : 'fr';
            $reference = $this->reference();
            $now = now();

            $order = Order::query()->create([
                'reference' => $reference,
                'access_token' => bin2hex(random_bytes(32)),
                'idempotency_key' => $draft->idempotencyKey,
                'customer_id' => $customer->id,
                'status' => OrderStatus::PendingConfirmation,
                'payment_method' => 'cod',
                'wilaya_id' => $wilaya->id,
                'commune_id' => $draft->communeId,
                'customer_name' => $draft->fullName,
                'customer_phone' => $phone,
                'wilaya_name' => (string) $wilaya->getTranslation('name', $locale, false),
                'commune_name' => (string) Commune::query()->find($draft->communeId)?->getTranslation('name', $locale, false),
                'delivery_address' => $draft->address,
                'customer_note' => filled($draft->note) ? $draft->note : null,
                'locale' => $locale,
                'currency' => 'DZD',
                'subtotal' => $subtotal,
                'delivery_fee' => $fee,
                'total' => $total,
            ]);

            $order->item()->create([
                'product_id' => $product->id,
                'product_variant_id' => $variant->id,
                'product_name' => (string) $product->getTranslation('name', $locale, false),
                'size' => $variant->size,
                'color_label' => (string) $variant->getTranslation('color_label', $locale, false),
                'unit_price' => $unit,
                'quantity' => $quantity,
                'line_total' => $subtotal,
            ]);

            $order->histories()->create([
                'from_status' => null,
                'to_status' => OrderStatus::PendingConfirmation,
                'user_id' => null,
                'note' => null,
                'created_at' => $now,
            ]);

            $order->attribution()->create($this->attribution($draft, $now));

            MarketingEvent::query()->create([
                'order_id' => $order->id,
                'event_name' => 'OrderSubmitted',
                'event_id' => 'OrderSubmitted:'.$reference,
                'status' => 'pending',
                'payload' => [
                    'currency' => 'DZD',
                    'value' => $total,
                    'content_ids' => [(string) $variant->id],
                    'order_reference' => $reference,
                ],
            ]);

            $created = true;

            return $order;
            }, 5);
        } catch (UniqueConstraintViolationException $exception) {
            $replay = Order::query()->where('idempotency_key', $draft->idempotencyKey)->first();

            if ($replay !== null) {
                return $replay;
            }

            throw $exception;
        }

        if ($created) {
            $this->afterCommit($order);
        }

        return $order;
    }

    private function afterCommit(Order $order): void
    {
        try {
            $email = config('commerce.notify_email');

            if (is_string($email) && $email !== '') {
                Notification::route('mail', $email)->notify(new OrderPlaced($order));
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        try {
            $recipients = User::query()->permission('orders.view')->where('is_active', true)->get();

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new NewOrderAlert($order->id, $order->reference));
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        try {
            $event = $order->marketingEvents()->where('event_name', 'OrderSubmitted')->first();

            if ($event !== null) {
                SendMetaConversion::dispatch($event->id);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function guardHoneypot(OrderDraft $draft): void
    {
        if (filled($draft->honeypot)) {
            throw ValidationException::withMessages([
                'order' => __('orders.validation.rejected'),
            ]);
        }

        if (preg_match('/^[0-9a-fA-F-]{36}$/', $draft->idempotencyKey) !== 1) {
            throw ValidationException::withMessages([
                'order' => __('orders.validation.rejected'),
            ]);
        }
    }

    private function validatedPhone(OrderDraft $draft): string
    {
        $phone = AlgerianMobile::normalize($draft->phone);

        if ($phone === null) {
            throw ValidationException::withMessages([
                'phone' => __('orders.validation.phone'),
            ]);
        }

        if (mb_strlen(trim($draft->fullName)) < 2 || mb_strlen($draft->fullName) > 160) {
            throw ValidationException::withMessages([
                'full_name' => __('orders.validation.name'),
            ]);
        }

        if (mb_strlen(trim($draft->address)) < 5 || mb_strlen($draft->address) > 500) {
            throw ValidationException::withMessages([
                'address' => __('orders.validation.address'),
            ]);
        }

        return $phone;
    }

    private function consumeRateLimits(string $ip, string $phone): void
    {
        $ipKey = 'orders-ip:'.$ip;
        $phoneKey = 'orders-phone:'.$phone;

        if (RateLimiter::tooManyAttempts($ipKey, 5) || RateLimiter::tooManyAttempts($phoneKey, 3)) {
            throw ValidationException::withMessages([
                'order' => __('orders.validation.rate'),
            ]);
        }

        RateLimiter::hit($ipKey, 60);
        RateLimiter::hit($phoneKey, 3600);
    }

    private function guardCatalog(?Product $product, ?ProductVariant $variant, OrderDraft $draft): void
    {
        if ($product === null || ! $product->is_active || $product->trashed()) {
            throw ValidationException::withMessages([
                'product' => __('orders.validation.product'),
            ]);
        }

        if ($variant === null || ! $variant->is_active || $variant->product_id !== $product->id) {
            throw ValidationException::withMessages([
                'variant' => __('orders.validation.variant'),
            ]);
        }

        if ($variant->id !== $draft->variantId) {
            throw ValidationException::withMessages([
                'variant' => __('orders.validation.variant'),
            ]);
        }
    }

    private function guardDelivery(?Wilaya $wilaya, OrderDraft $draft): void
    {
        if ($wilaya === null || ! $wilaya->canDeliver()) {
            throw ValidationException::withMessages([
                'wilaya_id' => __('orders.validation.wilaya'),
            ]);
        }

        $commune = Commune::query()
            ->whereKey($draft->communeId)
            ->where('wilaya_id', $wilaya->id)
            ->where('is_active', true)
            ->first();

        if ($commune === null) {
            throw ValidationException::withMessages([
                'commune_id' => __('orders.validation.commune'),
            ]);
        }
    }

    private function customer(OrderDraft $draft, string $phone, Wilaya $wilaya): Customer
    {
        $attributes = [
            'full_name' => trim($draft->fullName),
            'wilaya_id' => $wilaya->id,
            'commune_id' => $draft->communeId,
            'address' => trim($draft->address),
            'locale' => in_array($draft->locale, ['fr', 'ar'], true) ? $draft->locale : 'fr',
        ];

        $customer = Customer::query()->where('phone', $phone)->lockForUpdate()->first();

        if ($customer !== null) {
            $customer->fill($attributes)->save();

            return $customer;
        }

        try {
            return Customer::query()->create($attributes + ['phone' => $phone]);
        } catch (UniqueConstraintViolationException) {
            $customer = Customer::query()->where('phone', $phone)->lockForUpdate()->first();

            if ($customer === null) {
                throw ValidationException::withMessages([
                    'phone' => __('orders.validation.phone'),
                ]);
            }

            $customer->fill($attributes)->save();

            return $customer;
        }
    }

    private function recentDuplicate(string $phone, ProductVariant $variant, int $quantity): ?Order
    {
        $minutes = (int) config('commerce.duplicate_window_minutes', 3);

        return Order::query()
            ->where('customer_phone', $phone)
            ->where('status', OrderStatus::PendingConfirmation->value)
            ->where('created_at', '>=', now()->subMinutes($minutes))
            ->whereHas('item', function ($query) use ($variant, $quantity): void {
                $query->where('product_variant_id', $variant->id)->where('quantity', $quantity);
            })
            ->lockForUpdate()
            ->first();
    }

    private function reference(): string
    {
        $year = (int) now()->timezone('Africa/Algiers')->format('Y');
        $short = now()->timezone('Africa/Algiers')->format('y');
        $counter = OrderCounter::query()->where('year', $year)->lockForUpdate()->first();

        if ($counter === null) {
            try {
                $counter = OrderCounter::query()->create([
                    'year' => $year,
                    'current_value' => 0,
                ]);
            } catch (UniqueConstraintViolationException) {
                $counter = OrderCounter::query()->where('year', $year)->lockForUpdate()->first();
            }
        }

        if ($counter === null) {
            throw ValidationException::withMessages([
                'order' => __('orders.validation.rejected'),
            ]);
        }

        $next = $counter->current_value + 1;
        $counter->current_value = $next;
        $counter->save();

        return sprintf('CMD-%s%06d', $short, $next);
    }

    /**
     * @return array<string, mixed>
     */
    private function attribution(OrderDraft $draft, \Illuminate\Support\Carbon $now): array
    {
        $limits = [
            'utm_source' => 100,
            'utm_medium' => 100,
            'utm_campaign' => 150,
            'utm_content' => 150,
            'utm_term' => 150,
            'fbclid' => 255,
            'landing_url' => 500,
            'referrer' => 500,
        ];

        $values = ['marketing_consent' => false, 'captured_at' => $now];

        foreach ($limits as $key => $limit) {
            $raw = $draft->attribution[$key] ?? null;
            $values[$key] = is_string($raw) && $raw !== '' ? Str::limit(self::clean($raw), $limit, '') : null;
        }

        $values['fbc'] = null;
        $values['fbp'] = null;

        return $values;
    }

    public static function clean(string $value): string
    {
        $stripped = preg_replace('/[\x00-\x1F\x7F]/u', '', trim($value)) ?? '';

        return trim($stripped);
    }
}
