<?php

namespace Tests\Feature\Orders;

use App\Actions\Orders\PlaceOrder;
use App\Actions\Orders\TransitionOrderStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Models\Wilaya;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\WilayaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_changes_follow_the_lifecycle_and_keep_history(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $staff = User::factory()->withRole('staff')->create();
        $owner = User::factory()->withRole('owner')->create();
        $order = app(PlaceOrder::class)->handle(OrderWorld::draft(OrderWorld::open(), ['ip' => '203.0.113.80']));
        $workflow = app(TransitionOrderStatus::class);

        $workflow->transition($order, OrderStatus::Confirmed, $staff, 'Appel réussi');
        $this->assertNotNull($order->fresh()->confirmed_at);

        try {
            $workflow->transition($order->fresh(), OrderStatus::Delivered, $staff);
            $this->fail('A status was skipped.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $current = $order->fresh();
        $workflow->transition($current, OrderStatus::Preparing, $staff);
        $workflow->transition($current->fresh(), OrderStatus::Shipped, $staff);
        $delivered = $workflow->transition($current->fresh(), OrderStatus::Delivered, $staff);

        $this->assertSame(OrderStatus::Delivered, $delivered->status);
        $this->assertNotNull($delivered->delivered_at);
        $this->assertDatabaseHas('marketing_events', [
            'order_id' => $delivered->id,
            'event_name' => 'Purchase',
        ]);
        $this->assertSame(5, $delivered->histories()->count());

        $corrected = $workflow->transition($delivered, OrderStatus::Cancelled, $owner, 'Retour après livraison', corrective: true);

        $this->assertSame(OrderStatus::Cancelled, $corrected->status);
        $this->assertNotNull($corrected->delivered_at);
        $this->assertNotNull($corrected->cancelled_at);
        $this->assertSame(6, $corrected->histories()->count());

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $workflow->transition($corrected, OrderStatus::Confirmed, $staff, 'Non', corrective: true);
    }

    public function test_revenue_uses_delivered_orders_and_delivered_at(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $staff = User::factory()->withRole('staff')->create();
        $world = OrderWorld::open();
        $pending = app(PlaceOrder::class)->handle(OrderWorld::draft($world, ['phone' => '0555111001', 'ip' => '203.0.113.81']));
        $delivered = app(PlaceOrder::class)->handle(OrderWorld::draft($world, ['phone' => '0555111002', 'ip' => '203.0.113.82']));
        $old = app(PlaceOrder::class)->handle(OrderWorld::draft($world, [
            'phone' => '0555111003',
            'variantId' => $world['variant']->id,
            'ip' => '203.0.113.83',
        ]));

        $workflow = app(TransitionOrderStatus::class);
        foreach ([$delivered, $old] as $order) {
            $workflow->transition($order, OrderStatus::Confirmed, $staff);
            $workflow->transition($order->fresh(), OrderStatus::Preparing, $staff);
            $workflow->transition($order->fresh(), OrderStatus::Shipped, $staff);
            $workflow->transition($order->fresh(), OrderStatus::Delivered, $staff);
        }

        $old->refresh()->forceFill(['delivered_at' => Carbon::parse('2026-01-02 10:00:00')])->save();

        $this->assertSame('4300.00', Order::deliveredRevenue(now()->startOfDay(), now()->endOfDay()));
        $this->assertSame('8600.00', Order::deliveredRevenue());
        $this->assertSame('0.00', Order::deliveredRevenue(now()->addYear(), now()->addYear()->endOfDay()));
        $this->assertSame(OrderStatus::PendingConfirmation, $pending->fresh()->status);
    }

    public function test_wilayas_are_seeded_closed_until_a_fee_is_saved(): void
    {
        $this->seed(WilayaSeeder::class);
        $this->assertSame(69, Wilaya::query()->count());
        $this->assertSame(0, Wilaya::query()->deliverable()->count());

        $alger = Wilaya::query()->where('code', '16')->first();
        $alger->update(['delivery_fee' => '500.00', 'is_deliverable' => true]);
        $this->seed(WilayaSeeder::class);

        $this->assertSame(69, Wilaya::query()->count());
        $this->assertTrue($alger->fresh()->is_deliverable);
        $this->assertSame('500.00', $alger->fresh()->delivery_fee);

        $this->expectException(ValidationException::class);
        $alger->fresh()->update([
            'delivery_fee' => null,
            'is_deliverable' => true,
        ]);
    }
}
