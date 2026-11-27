<?php

namespace Tests\Feature\Orders;

use App\Models\Commune;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Wilaya;
use App\Orders\OrderDraft;
use Illuminate\Support\Str;

final class OrderWorld
{
    /**
     * @return array{wilaya: Wilaya, commune: Commune, product: Product, variant: ProductVariant}
     */
    public static function open(): array
    {
        $wilaya = Wilaya::factory()->deliverable('800.00')->create([
            'code' => '16',
            'name' => ['fr' => 'Alger', 'ar' => 'الجزائر'],
        ]);
        $commune = Commune::factory()->for($wilaya)->create([
            'slug' => 'sidi-mhamed',
            'name' => ['fr' => 'Sidi M\'Hamed', 'ar' => 'سيدي امحمد'],
        ]);
        $product = Product::factory()->visible()->create([
            'slug' => 'robe-elegante',
            'name' => ['fr' => 'Robe élégante', 'ar' => 'فستان أنيق'],
        ]);

        return [
            'wilaya' => $wilaya,
            'commune' => $commune,
            'product' => $product,
            'variant' => $product->variants()->first(),
        ];
    }

    /**
     * @param  array{wilaya: Wilaya, commune: Commune, product: Product, variant: ProductVariant}  $world
     * @param  array<string, mixed>  $overrides
     */
    public static function draft(array $world, array $overrides = []): OrderDraft
    {
        return new OrderDraft(
            productId: $overrides['productId'] ?? $world['product']->id,
            variantId: $overrides['variantId'] ?? $world['variant']->id,
            quantity: $overrides['quantity'] ?? 1,
            fullName: $overrides['fullName'] ?? 'Amira Bensalem',
            phone: $overrides['phone'] ?? '0555123456',
            wilayaId: $overrides['wilayaId'] ?? $world['wilaya']->id,
            communeId: $overrides['communeId'] ?? $world['commune']->id,
            address: $overrides['address'] ?? '12 rue Didouche Mourad',
            note: $overrides['note'] ?? null,
            idempotencyKey: $overrides['idempotencyKey'] ?? (string) Str::uuid(),
            locale: $overrides['locale'] ?? 'fr',
            ip: $overrides['ip'] ?? '203.0.113.10',
            attribution: $overrides['attribution'] ?? [],
            honeypot: $overrides['honeypot'] ?? null,
        );
    }
}
