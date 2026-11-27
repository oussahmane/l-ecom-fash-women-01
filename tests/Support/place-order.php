<?php

use App\Actions\Orders\PlaceOrder;
use App\Orders\OrderDraft;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$payload = json_decode((string) getenv('ORDER_PAYLOAD'), true);

if (! is_array($payload)) {
    fwrite(STDERR, "Missing order payload.\n");
    exit(1);
}

try {
    $order = app(PlaceOrder::class)->handle(new OrderDraft(
        productId: (int) $payload['productId'],
        variantId: (int) $payload['variantId'],
        quantity: (int) $payload['quantity'],
        fullName: (string) $payload['fullName'],
        phone: (string) $payload['phone'],
        wilayaId: (int) $payload['wilayaId'],
        communeId: (int) $payload['communeId'],
        address: (string) $payload['address'],
        note: null,
        idempotencyKey: (string) $payload['idempotencyKey'],
        locale: 'fr',
        ip: (string) $payload['ip'],
    ));

    echo json_encode([
        'ok' => true,
        'id' => $order->id,
        'reference' => $order->reference,
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    echo json_encode([
        'ok' => false,
        'error' => $exception->getMessage(),
    ], JSON_THROW_ON_ERROR);
    exit(1);
}
