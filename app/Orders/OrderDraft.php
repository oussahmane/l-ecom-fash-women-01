<?php

namespace App\Orders;

final class OrderDraft
{
    /**
     * @param  array<string, string|null>  $attribution
     */
    public function __construct(
        public readonly int $productId,
        public readonly int $variantId,
        public readonly int $quantity,
        public readonly string $fullName,
        public readonly string $phone,
        public readonly int $wilayaId,
        public readonly int $communeId,
        public readonly string $address,
        public readonly ?string $note,
        public readonly string $idempotencyKey,
        public readonly string $locale,
        public readonly string $ip,
        public readonly array $attribution = [],
        public readonly ?string $honeypot = null,
    ) {}
}
