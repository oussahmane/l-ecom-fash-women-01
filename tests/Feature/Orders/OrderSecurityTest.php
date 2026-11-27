<?php

namespace Tests\Feature\Orders;

use App\Actions\Orders\PlaceOrder;
use App\Livewire\Storefront\VariantPicker;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class OrderSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_repeated_attempts_from_one_address_are_limited(): void
    {
        $world = OrderWorld::open();

        for ($i = 1; $i <= 5; $i++) {
            try {
                app(PlaceOrder::class)->handle(OrderWorld::draft($world, [
                    'productId' => 999999,
                    'phone' => '055500000'.$i,
                    'ip' => '198.51.100.10',
                ]));
            } catch (ValidationException) {
                //
            }
        }

        try {
            app(PlaceOrder::class)->handle(OrderWorld::draft($world, [
                'phone' => '0666111222',
                'ip' => '198.51.100.10',
            ]));
            $this->fail('The rate limit did not stop the request.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('order', $exception->errors());
        }

        $this->assertSame(0, Order::query()->count());
        RateLimiter::clear('orders-ip:198.51.100.10');
    }

    public function test_the_confirmation_page_hides_the_customer_and_rejects_guesses(): void
    {
        $order = app(PlaceOrder::class)->handle(OrderWorld::draft(OrderWorld::open(), ['ip' => '203.0.113.90']));

        $this->get('/fr/commande/'.$order->access_token)
            ->assertOk()
            ->assertSee($order->reference, false)
            ->assertSee('noindex', false)
            ->assertSee('Robe élégante', false)
            ->assertDontSee('0555123456', false)
            ->assertDontSee('+213555123456', false)
            ->assertDontSee('Didouche', false);

        $this->get('/fr/commande/'.str_repeat('a', 64))->assertNotFound();
        $this->get('/fr/orders/'.$order->id)->assertNotFound();
    }

    public function test_order_administration_follows_the_role_matrix(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $order = app(PlaceOrder::class)->handle(OrderWorld::draft(OrderWorld::open(), ['ip' => '203.0.113.91']));

        $this->get('/admin/orders')->assertRedirect('/admin/login');

        $staff = User::factory()->withRole('staff')->create();
        $this->actingAs($staff)->get('/admin/orders')->assertOk();
        $this->actingAs($staff)->get('/admin/orders/'.$order->id)->assertOk()->assertSee($order->customer_phone, false);
        $this->actingAs($staff)->get('/admin/wilayas')->assertForbidden();
        $this->assertFalse($staff->can('orders.correct'));

        $manager = User::factory()->withRole('manager')->create();
        $this->actingAs($manager)->get('/admin/wilayas')->assertOk();
        $this->actingAs($manager)->get('/admin/customers')->assertOk();
        $this->assertFalse($manager->can('orders.correct'));
    }

    public function test_the_form_keeps_entered_values_and_ignores_a_posted_price(): void
    {
        $world = OrderWorld::open();

        Livewire::test(VariantPicker::class, ['productId' => $world['product']->id])
            ->set('fullName', 'Amira Bensalem')
            ->set('phone', '021000000')
            ->set('quantity', 2)
            ->call('submit')
            ->assertHasErrors(['phone'])
            ->assertSet('fullName', 'Amira Bensalem')
            ->assertSee(\App\Support\Money::format('7000.00'), false);

        $this->get('/fr?utm_source=instagram');
        $this->get('/fr/products/robe-elegante')->assertOk();

        Livewire::withQueryParams([])
            ->test(VariantPicker::class, ['productId' => $world['product']->id])
            ->set('fullName', 'Amira Bensalem')
            ->set('phone', '0555123456')
            ->set('wilayaId', $world['wilaya']->id)
            ->set('communeId', $world['commune']->id)
            ->set('address', '12 rue Didouche Mourad')
            ->call('submit')
            ->assertRedirect();

        $this->assertSame('instagram', Order::query()->first()->attribution->utm_source);
        $this->assertSame('3500.00', Order::query()->first()->item->unit_price);
    }
}
