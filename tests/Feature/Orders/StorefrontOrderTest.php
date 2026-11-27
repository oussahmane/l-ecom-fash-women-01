<?php

namespace Tests\Feature\Orders;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_french_and_arabic_product_pages_contain_the_order_form(): void
    {
        $world = OrderWorld::open();

        $this->get('/fr/products/robe-elegante')
            ->assertOk()
            ->assertSee(__('store.order.submit'), false)
            ->assertSee('bg-rosewood', false)
            ->assertSee('id="order"', false);

        app()->setLocale('ar');

        $this->get('/ar/products/robe-elegante')
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee(__('store.order.name'), false)
            ->assertSee(__('store.order.submit'), false);

        $order = Order::query()->create([
            'reference' => 'CMD-26000099',
            'access_token' => str_repeat('b', 64),
            'idempotency_key' => '11111111-1111-1111-1111-111111111111',
            'customer_id' => \App\Models\Customer::query()->create([
                'full_name' => 'Amira',
                'phone' => '+213555000999',
                'locale' => 'ar',
            ])->id,
            'status' => 'pending_confirmation',
            'payment_method' => 'cod',
            'wilaya_id' => $world['wilaya']->id,
            'commune_id' => $world['commune']->id,
            'customer_name' => 'Amira',
            'customer_phone' => '+213555000999',
            'wilaya_name' => 'الجزائر',
            'commune_name' => 'سيدي امحمد',
            'delivery_address' => 'عنوان',
            'locale' => 'ar',
            'currency' => 'DZD',
            'subtotal' => '3500.00',
            'delivery_fee' => '800.00',
            'total' => '4300.00',
        ]);
        $order->item()->create([
            'product_id' => $world['product']->id,
            'product_variant_id' => $world['variant']->id,
            'product_name' => 'فستان أنيق',
            'size' => 'S',
            'color_label' => 'أسود',
            'unit_price' => '3500.00',
            'quantity' => 1,
            'line_total' => '3500.00',
        ]);

        $this->get('/ar/commande/'.str_repeat('b', 64))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('فستان أنيق', false)
            ->assertSee(__('store.confirmation.lead'), false)
            ->assertDontSee('عنوان', false);
    }
}
