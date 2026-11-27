<?php

namespace Tests\Feature\Orders;

use App\Actions\Orders\PlaceOrder;
use App\Models\Commune;
use App\Models\Customer;
use App\Models\MarketingAttribution;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Wilaya;
use App\Orders\OrderDraft;
use App\Jobs\Marketing\SendMetaConversion;
use App\Support\AlgerianMobile;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PlaceOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_valid_order_snapshots_the_price_and_creates_one_line(): void
    {
        Queue::fake();
        $world = OrderWorld::open();
        ProductVariant::factory()->for($world['product'])->create([
            'size' => 'M',
            'color_code' => 'beige',
            'color_label' => ['fr' => '', 'ar' => ''],
            'color_hex' => null,
            'price' => '3800.00',
        ]);

        $order = app(PlaceOrder::class)->handle(OrderWorld::draft($world, [
            'quantity' => 2,
            'locale' => 'fr',
            'attribution' => ['utm_source' => 'instagram', 'fbclid' => 'click-1'],
        ]));

        $this->assertSame('pending_confirmation', $order->status->value);
        $this->assertSame('cod', $order->payment_method);
        $this->assertMatchesRegularExpression('/^CMD-\d{8}$/', $order->reference);
        $this->assertSame(64, strlen($order->access_token));
        $this->assertSame('7000.00', $order->subtotal);
        $this->assertSame('800.00', $order->delivery_fee);
        $this->assertSame('7800.00', $order->total);
        $this->assertSame(1, OrderItem::query()->where('order_id', $order->id)->count());
        $this->assertSame('Robe élégante', $order->item->product_name);
        $this->assertSame('S', $order->item->size);
        $this->assertSame('3500.00', $order->item->unit_price);
        $this->assertSame('7000.00', $order->item->line_total);
        $this->assertSame('instagram', $order->attribution->utm_source);
        $this->assertNull($order->attribution->fbc);
        $this->assertFalse($order->attribution->marketing_consent);
        $this->assertSame(1, $order->histories()->count());
        $this->assertDatabaseHas('marketing_events', [
            'order_id' => $order->id,
            'event_name' => 'OrderSubmitted',
            'status' => 'pending',
        ]);
        $event = $order->marketingEvents()->first();
        $this->assertArrayNotHasKey('phone', $event->payload);
        $this->assertSame($order->reference, $event->payload['order_reference']);
        Queue::assertPushed(SendMetaConversion::class);

        (new SendMetaConversion($event->id))->handle();

        $this->assertDatabaseHas('marketing_events', [
            'id' => $event->id,
            'status' => 'skipped',
            'skip_reason' => 'consent_denied',
        ]);

        $world['product']->update(['name' => ['fr' => 'Autre nom', 'ar' => 'اسم آخر']]);
        $world['variant']->update(['price' => '9999.00']);
        $world['wilaya']->update(['delivery_fee' => '100.00']);

        $this->assertSame('Robe élégante', $order->item->fresh()->product_name);
        $this->assertSame('3500.00', $order->item->fresh()->unit_price);
        $this->assertSame('800.00', $order->fresh()->delivery_fee);
    }

    public function test_phone_numbers_are_normalized_and_customers_are_matched(): void
    {
        $this->assertSame('+213555123456', AlgerianMobile::normalize('0555 12 34 56'));
        $this->assertSame('+213555123456', AlgerianMobile::normalize('+213555123456'));
        $this->assertSame('+213555123456', AlgerianMobile::normalize('00213555123456'));
        $this->assertNull(AlgerianMobile::normalize('021123456'));
        $this->assertNull(AlgerianMobile::normalize('055512345'));

        $world = OrderWorld::open();
        $first = app(PlaceOrder::class)->handle(OrderWorld::draft($world, [
            'phone' => '0555123456',
            'fullName' => 'Amira Bensalem',
            'ip' => '203.0.113.20',
        ]));
        $secondVariant = ProductVariant::factory()->for($world['product'])->create([
            'size' => 'M',
            'color_code' => 'beige',
            'color_label' => ['fr' => '', 'ar' => ''],
            'color_hex' => null,
            'price' => '3800.00',
        ]);
        $second = app(PlaceOrder::class)->handle(OrderWorld::draft($world, [
            'variantId' => $secondVariant->id,
            'phone' => '+213555123456',
            'fullName' => 'Amira K.',
            'address' => '8 rue Hassiba',
            'ip' => '203.0.113.21',
        ]));

        $this->assertSame(1, Customer::query()->count());
        $this->assertSame($first->customer_id, $second->customer_id);
        $this->assertSame('Amira K.', $second->customer->full_name);
        $this->assertSame('Amira Bensalem', $first->fresh()->customer_name);
        $this->assertSame('8 rue Hassiba', $second->customer->address);
    }

    public function test_invalid_catalog_and_delivery_choices_are_rejected(): void
    {
        $world = OrderWorld::open();
        $other = Product::factory()->visible()->create();

        $this->assertPlaceFails(OrderWorld::draft($world, ['productId' => 999999, 'phone' => '0555000001', 'ip' => '203.0.113.30']), 'product');

        $world['product']->update(['is_active' => false]);
        $this->assertPlaceFails(OrderWorld::draft($world, ['phone' => '0555000002', 'ip' => '203.0.113.31']), 'product');
        $world['product']->update(['is_active' => true]);

        ProductVariant::factory()->for($world['product'])->create([
            'size' => 'M',
            'color_code' => 'beige',
            'color_label' => ['fr' => '', 'ar' => ''],
            'color_hex' => null,
            'price' => '3800.00',
        ]);
        $world['variant']->update(['is_active' => false]);
        $this->assertPlaceFails(OrderWorld::draft($world, ['phone' => '0555000003', 'ip' => '203.0.113.32']), 'variant');
        $world['variant']->update(['is_active' => true]);

        $this->assertPlaceFails(OrderWorld::draft($world, [
            'variantId' => $other->variants()->first()->id,
            'phone' => '0555000004',
            'ip' => '203.0.113.33',
        ]), 'variant');

        $closed = Wilaya::factory()->create(['code' => '32']);
        $this->assertPlaceFails(OrderWorld::draft($world, [
            'wilayaId' => $closed->id,
            'phone' => '0666000005',
            'ip' => '203.0.113.34',
        ]), 'wilaya_id');

        $this->assertPlaceFails(OrderWorld::draft($world, ['phone' => '021000000', 'ip' => '203.0.113.35']), 'phone');

        $elsewhere = Commune::factory()->for(Wilaya::factory()->create(['code' => '33']))->create();
        $this->assertPlaceFails(OrderWorld::draft($world, [
            'communeId' => $elsewhere->id,
            'phone' => '0555000006',
            'ip' => '203.0.113.36',
        ]), 'commune_id');
    }

    public function test_a_repeated_submission_returns_the_original_order(): void
    {
        $world = OrderWorld::open();
        $key = (string) Str::uuid();
        $draft = OrderWorld::draft($world, ['idempotencyKey' => $key, 'ip' => '203.0.113.40']);
        $first = app(PlaceOrder::class)->handle($draft);
        $second = app(PlaceOrder::class)->handle($draft);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Order::query()->count());

        $window = app(PlaceOrder::class)->handle(OrderWorld::draft($world, [
            'idempotencyKey' => (string) Str::uuid(),
            'ip' => '203.0.113.41',
        ]));

        $this->assertSame($first->id, $window->id);
    }

    public function test_a_failed_write_rolls_the_order_back(): void
    {
        $world = OrderWorld::open();

        MarketingAttribution::creating(function (): void {
            throw new \RuntimeException('attribution failed');
        });

        try {
            app(PlaceOrder::class)->handle(OrderWorld::draft($world, ['ip' => '203.0.113.50']));
            $this->fail('The order was stored after a failed write.');
        } catch (\RuntimeException) {
            $this->assertSame(0, Order::query()->count());
            $this->assertSame(0, OrderItem::query()->count());
            $this->assertSame(0, Customer::query()->count());
        } finally {
            MarketingAttribution::flushEventListeners();
        }
    }

    public function test_quantity_uses_the_database_price(): void
    {
        $world = OrderWorld::open();
        $order = app(PlaceOrder::class)->handle(OrderWorld::draft($world, [
            'quantity' => 3,
            'ip' => '203.0.113.60',
        ]));

        $this->assertTrue(Money::same($order->subtotal, '10500.00'));
        $this->assertTrue(Money::same($order->total, '11300.00'));
    }

    public function test_a_failed_notification_does_not_remove_the_order(): void
    {
        config([
            'commerce.notify_email' => 'desk@example.test',
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.timeout' => 1,
        ]);

        $order = app(PlaceOrder::class)->handle(OrderWorld::draft(OrderWorld::open(), ['ip' => '203.0.113.72']));

        $this->assertSame(1, Order::query()->count());
        $this->assertSame($order->id, Order::query()->value('id'));
    }

    public function test_a_honeypot_submission_is_rejected(): void
    {
        $world = OrderWorld::open();

        $this->assertPlaceFails(OrderWorld::draft($world, [
            'honeypot' => 'https://spam.example',
            'ip' => '203.0.113.71',
        ]), 'order');
    }

    public function test_a_variant_on_an_order_cannot_be_deleted(): void
    {
        $world = OrderWorld::open();
        app(PlaceOrder::class)->handle(OrderWorld::draft($world, ['ip' => '203.0.113.70']));

        $this->expectException(ValidationException::class);

        $world['variant']->delete();
    }

    private function assertPlaceFails(OrderDraft $draft, string $key): void
    {
        try {
            app(PlaceOrder::class)->handle($draft);
            $this->fail('The order was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($key, $exception->errors());
        }

        $this->assertSame(0, Order::query()->count());
    }
}
