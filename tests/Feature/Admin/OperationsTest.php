<?php

namespace Tests\Feature\Admin;

use App\Actions\Messages\StoreContactMessage;
use App\Actions\Orders\PlaceOrder;
use App\Actions\Orders\TransitionOrderStatus;
use App\Dashboard\BusinessReport;
use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Livewire\Storefront\ContactForm;
use App\Models\ActivityLog;
use App\Models\Message;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Settings\StoreSettings;
use App\Support\Money;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Orders\OrderWorld;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_empty_dashboard_reports_zero_revenue(): void
    {
        $report = BusinessReport::fromFilters(['range' => 'today']);

        $this->assertSame(0, $report->orderCounts()['total']);
        $this->assertSame('0.00', $report->deliveredRevenue());
        $this->assertSame('0.00', Order::deliveredRevenue());
    }

    public function test_revenue_uses_delivered_orders_and_delivered_at(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $staff = User::factory()->withRole('staff')->create();
        $order = app(PlaceOrder::class)->handle(OrderWorld::draft(OrderWorld::open(), ['ip' => '203.0.113.120']));
        $workflow = app(TransitionOrderStatus::class);
        $workflow->transition($order, OrderStatus::Confirmed, $staff);
        $workflow->transition($order->fresh(), OrderStatus::Preparing, $staff);
        $workflow->transition($order->fresh(), OrderStatus::Shipped, $staff);
        $workflow->transition($order->fresh(), OrderStatus::Delivered, $staff);
        $order->refresh()->forceFill([
            'delivered_at' => Carbon::parse('2026-11-20 12:00:00', 'Africa/Algiers'),
        ])->save();

        $this->assertSame('0.00', Order::deliveredRevenue(
            Carbon::parse('2026-11-27', 'Africa/Algiers')->startOfDay(),
            Carbon::parse('2026-11-27', 'Africa/Algiers')->endOfDay(),
        ));
        $this->assertSame('4300.00', Order::deliveredRevenue(
            Carbon::parse('2026-11-20', 'Africa/Algiers')->startOfDay(),
            Carbon::parse('2026-11-20', 'Africa/Algiers')->endOfDay(),
        ));
        $this->assertSame('4300.00', BusinessReport::fromFilters([
            'range' => 'custom',
            'from' => '2026-11-20',
            'until' => '2026-11-19',
        ])->deliveredRevenue());
        $this->assertSame(4, ActivityLog::query()->where('description', 'orders.status_changed')->count());
    }

    public function test_contact_messages_are_validated_limited_and_archived_by_staff(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $action = app(StoreContactMessage::class);

        $message = $action->handle([
            'name' => 'Amira Bensalem',
            'phone' => '0555123499',
            'email' => null,
            'subject' => 'Taille',
            'body' => 'Bonjour, je cherche une robe.',
            'preferred_contact' => 'phone',
            'locale' => 'fr',
            'ip' => '203.0.113.130',
        ]);

        $this->assertSame('unread', $message->status);
        $this->assertSame('+213555123499', $message->phone);

        try {
            $action->handle([
                'name' => 'Amira',
                'phone' => null,
                'email' => null,
                'body' => 'Sans contact',
                'locale' => 'fr',
                'ip' => '203.0.113.131',
            ]);
            $this->fail('A message without contact was stored.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('phone', $exception->errors());
        }

        try {
            $action->handle([
                'name' => 'Bot',
                'email' => 'bot@example.test',
                'body' => 'Spam message here',
                'locale' => 'fr',
                'ip' => '203.0.113.132',
                'honeypot' => 'filled',
            ]);
            $this->fail('The honeypot was accepted.');
        } catch (ValidationException) {
            $this->assertSame(1, Message::query()->count());
        }

        foreach ([1, 2, 3] as $attempt) {
            $action->handle([
                'name' => 'Amira',
                'email' => 'amira@example.test',
                'body' => 'Message '.$attempt,
                'locale' => 'ar',
                'ip' => '203.0.113.133',
            ]);
        }

        try {
            $action->handle([
                'name' => 'Amira',
                'email' => 'amira@example.test',
                'body' => 'Too many',
                'locale' => 'fr',
                'ip' => '203.0.113.133',
            ]);
            $this->fail('The contact rate limit did not stop the request.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('message', $exception->errors());
        }

        $staff = User::factory()->withRole('staff')->create();
        $this->actingAs($staff)->get('/admin/messages')->assertOk();
        $message->markRead();
        $this->assertSame('read', $message->fresh()->status);
        $this->assertNotNull($message->fresh()->read_at);
        $message->archive();
        $this->assertSame('archived', $message->fresh()->status);

        $this->get('/fr')->assertOk()->assertSee(__('store.contact.send'), false);
        app()->setLocale('ar');
        $this->get('/ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee(__('store.contact.send'), false);
    }

    public function test_settings_are_owner_only_and_secrets_stay_encrypted(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $owner = User::factory()->withRole('owner')->create();
        $manager = User::factory()->withRole('manager')->create();
        $staff = User::factory()->withRole('staff')->create();

        $this->actingAs($manager)->get('/admin/settings')->assertForbidden();
        $this->actingAs($staff)->get('/admin/settings')->assertForbidden();
        $this->actingAs($owner)->get('/admin/settings')->assertOk();

        $settings = app(StoreSettings::class);
        $settings->putText('general', 'general.name', 'Maison Test', $owner);
        $settings->putSecret('meta', 'meta.capi_token', 'secret-token-value', $owner);

        $this->get('/fr')->assertSee('Maison Test', false);
        $raw = DB::table('settings')->where('key', 'meta.capi_token')->value('secret');
        $this->assertIsString($raw);
        $this->assertStringNotContainsString('secret-token-value', $raw);
        $this->assertSame('secret-token-value', Setting::query()->where('key', 'meta.capi_token')->first()->secret);
        $this->assertArrayNotHasKey('meta.capi_token', $settings->publicMap());
    }

    public function test_delivery_changes_keep_the_order_snapshot_and_block_deletion(): void
    {
        $world = OrderWorld::open();
        $order = app(PlaceOrder::class)->handle(OrderWorld::draft($world, ['ip' => '203.0.113.140']));
        $fee = $order->delivery_fee;

        $world['wilaya']->update([
            'delivery_fee' => '1200.00',
            'is_deliverable' => true,
        ]);

        $this->assertSame($fee, $order->fresh()->delivery_fee);
        $this->assertNotSame($fee, $world['wilaya']->fresh()->delivery_fee);

        try {
            $world['commune']->delete();
            $this->fail('A commune used by an order was deleted.');
        } catch (ValidationException) {
            $this->assertNotNull($world['commune']->fresh());
        }

        try {
            $world['wilaya']->delete();
            $this->fail('A wilaya used by an order was deleted.');
        } catch (ValidationException) {
            $this->assertNotNull($world['wilaya']->fresh());
        }
    }

    public function test_order_search_print_and_export_stay_inside_the_panel(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $world = OrderWorld::open();
        $order = app(PlaceOrder::class)->handle(OrderWorld::draft($world, ['ip' => '203.0.113.160']));
        $snapshot = (string) $order->item->unit_price;
        $world['variant']->update(['price' => '9999.00']);
        $staff = User::factory()->withRole('staff')->create();

        $this->get('/admin/orders')->assertRedirect();
        $this->get('/orders.csv')->assertNotFound();

        Livewire::actingAs($staff)
            ->test(ListOrders::class)
            ->searchTable($order->reference)
            ->assertCanSeeTableRecords([$order])
            ->callAction('export');

        $this->actingAs($staff)
            ->get('/admin/orders/'.$order->id)
            ->assertOk()
            ->assertSee(__('admin.orders.print'), false)
            ->assertSee('tel:'.$order->customer_phone, false)
            ->assertSee(Money::format($snapshot), false)
            ->assertDontSee(Money::format('9999.00'), false);
    }

    public function test_a_new_order_notifies_staff_without_the_customer_phone(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $staff = User::factory()->withRole('staff')->create();
        $order = app(PlaceOrder::class)->handle(OrderWorld::draft(OrderWorld::open(), ['ip' => '203.0.113.170']));

        $notification = $staff->notifications()->first();
        $this->assertNotNull($notification);
        $encoded = json_encode($notification->data);
        $this->assertStringContainsString($order->reference, (string) $encoded);
        $this->assertStringNotContainsString($order->customer_phone, (string) $encoded);
        $this->assertNotNull($order->fresh());
    }

    public function test_the_public_contact_form_stores_a_message(): void
    {
        Livewire::test(ContactForm::class)
            ->set('name', 'Amira Bensalem')
            ->set('email', 'amira@example.test')
            ->set('body', 'Bonjour la maison')
            ->call('submit')
            ->assertSet('sent', true);

        $this->assertDatabaseHas('messages', [
            'email' => 'amira@example.test',
            'status' => 'unread',
        ]);
    }

    public function test_staff_can_open_a_customer_and_not_the_settings(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $order = app(PlaceOrder::class)->handle(OrderWorld::draft(OrderWorld::open(), ['ip' => '203.0.113.150']));
        $staff = User::factory()->withRole('staff')->create();

        $this->actingAs($staff)
            ->get('/admin/customers/'.$order->customer_id)
            ->assertOk()
            ->assertSee($order->customer_phone, false)
            ->assertSee(__('admin.customers.revenue'), false);

        $this->actingAs($staff)->get('/admin/orders')->assertOk();
        $this->assertFalse($staff->can('settings.manage'));
    }
}
