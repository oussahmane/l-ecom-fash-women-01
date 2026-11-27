<?php

namespace Tests\Feature\Orders;

use App\Models\Category;
use App\Models\Commune;
use App\Models\Customer;
use App\Models\MarketingEvent;
use App\Models\Order;
use App\Models\OrderCounter;
use App\Models\Product;
use App\Models\Wilaya;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MariaDbOrderConcurrencyTest extends TestCase
{
    public function test_two_processes_cannot_create_the_same_order_twice(): void
    {
        if (getenv('MARIADB_INTEGRATION') !== '1') {
            $this->markTestSkipped('Set MARIADB_INTEGRATION=1 to exercise MariaDB row locks.');
        }

        $this->useLiveDatabase();
        $started = time();

        $category = Category::query()->where('is_active', true)->first();
        $this->assertNotNull($category);

        $wilaya = Wilaya::query()->create([
            'code' => '99',
            'name' => ['fr' => 'Test', 'ar' => 'اختبار'],
            'delivery_fee' => '450.00',
            'is_deliverable' => true,
            'sort_order' => 99,
        ]);
        $commune = Commune::query()->create([
            'wilaya_id' => $wilaya->id,
            'slug' => 'phase3-concurrency',
            'name' => ['fr' => 'Centre', 'ar' => 'المركز'],
            'is_active' => true,
        ]);
        $product = Product::factory()->visible()->create([
            'category_id' => $category->id,
            'slug' => 'phase3-concurrency-probe',
            'name' => ['fr' => 'Probe', 'ar' => 'تجربة'],
        ]);
        $variant = $product->variants()->first();

        $base = [
            'productId' => $product->id,
            'variantId' => $variant->id,
            'quantity' => 1,
            'fullName' => 'Amira Bensalem',
            'address' => '12 rue de test',
            'wilayaId' => $wilaya->id,
            'communeId' => $commune->id,
        ];

        try {
            $shared = (string) Str::uuid();
            $same = $this->pair([
                $base + ['phone' => '0555019001', 'idempotencyKey' => $shared, 'ip' => '203.0.113.201'],
                $base + ['phone' => '0555019001', 'idempotencyKey' => $shared, 'ip' => '203.0.113.202'],
            ]);

            $this->assertTrue($same[0]['ok'], $same[0]['error'] ?? '');
            $this->assertTrue($same[1]['ok'], $same[1]['error'] ?? '');
            $this->assertSame($same[0]['id'], $same[1]['id']);
            $this->assertSame(1, Order::query()->where('idempotency_key', $shared)->count());

            $separate = $this->pair([
                $base + ['phone' => '0555019002', 'idempotencyKey' => (string) Str::uuid(), 'ip' => '203.0.113.203'],
                $base + ['phone' => '0666019003', 'idempotencyKey' => (string) Str::uuid(), 'ip' => '203.0.113.204'],
            ]);

            $this->assertTrue($separate[0]['ok'], $separate[0]['error'] ?? '');
            $this->assertTrue($separate[1]['ok'], $separate[1]['error'] ?? '');
            $this->assertNotSame($separate[0]['id'], $separate[1]['id']);
            $this->assertNotSame($separate[0]['reference'], $separate[1]['reference']);

            $windowKeyA = (string) Str::uuid();
            $windowKeyB = (string) Str::uuid();
            $window = $this->pair([
                $base + ['phone' => '0555019004', 'idempotencyKey' => $windowKeyA, 'ip' => '203.0.113.205'],
                $base + ['phone' => '0555019004', 'idempotencyKey' => $windowKeyB, 'ip' => '203.0.113.206'],
            ]);

            $this->assertTrue($window[0]['ok'], $window[0]['error'] ?? '');
            $this->assertTrue($window[1]['ok'], $window[1]['error'] ?? '');
            $this->assertSame($window[0]['id'], $window[1]['id']);
            $this->assertSame(1, Order::query()->where('customer_phone', '+213555019004')->count());
        } finally {
            $this->cleanup($product, $wilaya, $commune, $started);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $payloads
     * @return list<array<string, mixed>>
     */
    private function pair(array $payloads): array
    {
        $running = [];

        foreach ($payloads as $payload) {
            $environment = getenv();
            unset(
                $environment['DB_CONNECTION'],
                $environment['DB_DATABASE'],
                $environment['DB_URL'],
                $environment['DB_HOST'],
                $environment['DB_PORT'],
                $environment['DB_USERNAME'],
                $environment['DB_PASSWORD'],
                $environment['QUEUE_CONNECTION'],
                $environment['CACHE_STORE'],
            );
            $environment['ORDER_PAYLOAD'] = json_encode($payload, JSON_THROW_ON_ERROR);

            $pipes = [];
            $process = proc_open(
                [PHP_BINARY, base_path('tests/Support/place-order.php')],
                [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
                base_path(),
                $environment,
            );
            $running[] = [$process, $pipes];
        }

        $results = [];

        foreach ($running as [$process, $pipes]) {
            $output = stream_get_contents($pipes[1]);
            $error = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);
            $decoded = json_decode($output, true);
            $results[] = is_array($decoded) ? $decoded : ['ok' => false, 'error' => trim($output."\n".$error)];
        }

        return $results;
    }

    private function cleanup(Product $product, Wilaya $wilaya, Commune $commune, int $started): void
    {
        $orders = Order::query()->where('wilaya_id', $wilaya->id)->get();

        DB::table('jobs')
            ->where('payload', 'like', '%SendMetaConversion%')
            ->where('created_at', '>=', $started)
            ->delete();
        DB::table('failed_jobs')
            ->where('payload', 'like', '%SendMetaConversion%')
            ->where('failed_at', '>=', now()->subHour())
            ->delete();

        MarketingEvent::query()->whereIn('order_id', $orders->modelKeys())->delete();
        foreach ($orders as $order) {
            $order->attribution()->delete();
            $order->histories()->delete();
            $order->item()->delete();
            $order->delete();
        }

        Customer::query()->whereIn('phone', [
            '+213555019001',
            '+213555019002',
            '+213666019003',
            '+213555019004',
        ])->delete();

        $product->forceDelete();
        $commune->delete();
        $wilaya->delete();

        $year = (int) now()->timezone('Africa/Algiers')->format('Y');

        if (Order::query()->count() === 0) {
            OrderCounter::query()->where('year', $year)->delete();
        }

        DB::table('cache')->where('key', 'like', '%orders-ip:203.0.113.20%')->delete();
        DB::table('cache')->where('key', 'like', '%orders-phone:+213555019%')->delete();
        DB::table('cache')->where('key', 'like', '%orders-phone:+213666019%')->delete();
    }

    private function useLiveDatabase(): void
    {
        $settings = [];
        $contents = file_get_contents(base_path('.env'));

        foreach (['DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'] as $key) {
            preg_match('/^'.preg_quote($key, '/').'=(.*)$/m', (string) $contents, $matches);
            $settings[$key] = trim($matches[1] ?? '', " \t\"'");
        }

        config([
            'database.default' => 'mariadb',
            'database.connections.mariadb.host' => $settings['DB_HOST'],
            'database.connections.mariadb.port' => $settings['DB_PORT'],
            'database.connections.mariadb.database' => $settings['DB_DATABASE'],
            'database.connections.mariadb.username' => $settings['DB_USERNAME'],
            'database.connections.mariadb.password' => $settings['DB_PASSWORD'],
        ]);

        DB::purge('mariadb');
        DB::setDefaultConnection('mariadb');
    }
}
