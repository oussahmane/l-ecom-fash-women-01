<?php

namespace Tests\Feature;

use PDO;
use Tests\TestCase;

class MariaDbSchemaTest extends TestCase
{
    public function test_the_application_database_uses_innodb_and_utf8mb4(): void
    {
        if (getenv('MARIADB_INTEGRATION') !== '1') {
            $this->markTestSkipped('Set MARIADB_INTEGRATION=1 to check the MariaDB schema.');
        }

        $settings = $this->envValues(['DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD']);
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $settings['DB_HOST'], $settings['DB_PORT'], $settings['DB_DATABASE']),
            $settings['DB_USERNAME'],
            $settings['DB_PASSWORD'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );

        $table = $pdo->query(
            "SELECT ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = ".$pdo->quote($settings['DB_DATABASE'])." AND TABLE_NAME = 'users'",
        )->fetch(PDO::FETCH_ASSOC);

        $this->assertSame('InnoDB', $table['ENGINE']);
        $this->assertStringStartsWith('utf8mb4', $table['TABLE_COLLATION']);

        $columns = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
        $this->assertContains('locale', $columns);
        $this->assertContains('is_active', $columns);
        $this->assertContains('last_login_at', $columns);

        foreach (['categories', 'products', 'product_images', 'product_variants'] as $name) {
            $catalog = $pdo->query(
                "SELECT ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = ".$pdo->quote($settings['DB_DATABASE'])." AND TABLE_NAME = ".$pdo->quote($name),
            )->fetch(PDO::FETCH_ASSOC);

            $this->assertSame('InnoDB', $catalog['ENGINE'], $name);
            $this->assertStringStartsWith('utf8mb4', $catalog['TABLE_COLLATION'], $name);
        }

        $price = $pdo->query("SHOW COLUMNS FROM product_variants LIKE 'price'")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('decimal(12,2)', $price['Type']);

        $indexes = $pdo->query('SHOW INDEX FROM product_variants')->fetchAll(PDO::FETCH_ASSOC);
        $unique = array_values(array_filter($indexes, fn (array $index): bool => (int) $index['Non_unique'] === 0 && $index['Key_name'] !== 'PRIMARY'));
        $columnsByIndex = [];

        foreach ($unique as $index) {
            $columnsByIndex[$index['Key_name']][] = $index['Column_name'];
        }

        $this->assertContains(['product_id', 'size', 'color_code'], array_values($columnsByIndex));

        foreach ([
            'wilayas',
            'communes',
            'customers',
            'order_counters',
            'orders',
            'order_items',
            'order_status_histories',
            'marketing_attributions',
            'marketing_events',
        ] as $name) {
            $orderTable = $pdo->query(
                "SELECT ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = ".$pdo->quote($settings['DB_DATABASE'])." AND TABLE_NAME = ".$pdo->quote($name),
            )->fetch(PDO::FETCH_ASSOC);

            $this->assertSame('InnoDB', $orderTable['ENGINE'], $name);
            $this->assertStringStartsWith('utf8mb4', $orderTable['TABLE_COLLATION'], $name);
        }

        foreach ([
            'wilayas.delivery_fee',
            'orders.subtotal',
            'orders.delivery_fee',
            'orders.total',
            'order_items.unit_price',
            'order_items.line_total',
        ] as $qualified) {
            [$tableName, $column] = explode('.', $qualified);
            $money = $pdo->query('SHOW COLUMNS FROM '.$tableName." LIKE ".$pdo->quote($column))->fetch(PDO::FETCH_ASSOC);
            $this->assertSame('decimal(12,2)', $money['Type'], $qualified);
        }

        $status = $pdo->query("SHOW COLUMNS FROM orders LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
        $this->assertStringContainsString('pending_confirmation', $status['Type']);
        $this->assertStringContainsString('delivered', $status['Type']);

        $payment = $pdo->query("SHOW COLUMNS FROM orders LIKE 'payment_method'")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame("enum('cod')", $payment['Type']);

        $itemIndexes = $pdo->query('SHOW INDEX FROM order_items')->fetchAll(PDO::FETCH_ASSOC);
        $orderItemUnique = array_filter($itemIndexes, fn (array $index): bool => $index['Column_name'] === 'order_id' && (int) $index['Non_unique'] === 0);
        $this->assertNotEmpty($orderItemUnique);

        $orderIndexes = $pdo->query('SHOW INDEX FROM orders')->fetchAll(PDO::FETCH_ASSOC);
        $orderUnique = [];

        foreach ($orderIndexes as $index) {
            if ((int) $index['Non_unique'] === 0) {
                $orderUnique[$index['Key_name']][] = $index['Column_name'];
            }
        }

        $this->assertContains(['idempotency_key'], array_values($orderUnique));
        $this->assertContains(['access_token'], array_values($orderUnique));
        $this->assertContains(['reference'], array_values($orderUnique));

        foreach (['messages', 'settings', 'activity_logs', 'notifications'] as $name) {
            $operations = $pdo->query(
                "SELECT ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = ".$pdo->quote($settings['DB_DATABASE'])." AND TABLE_NAME = ".$pdo->quote($name),
            )->fetch(PDO::FETCH_ASSOC);

            $this->assertSame('InnoDB', $operations['ENGINE'], $name);
            $this->assertStringStartsWith('utf8mb4', $operations['TABLE_COLLATION'], $name);
        }

        $messageColumns = $pdo->query('SHOW COLUMNS FROM messages')->fetchAll(PDO::FETCH_COLUMN);
        $this->assertContains('preferred_contact', $messageColumns);
        $this->assertContains('archived_at', $messageColumns);
        $this->assertContains('read_at', $messageColumns);

        $settingColumns = $pdo->query('SHOW COLUMNS FROM settings')->fetchAll(PDO::FETCH_COLUMN);
        $this->assertContains('secret', $settingColumns);
        $this->assertContains('value', $settingColumns);

        $activityColumns = $pdo->query('SHOW COLUMNS FROM activity_logs')->fetchAll(PDO::FETCH_COLUMN);
        $this->assertNotContains('updated_at', $activityColumns);
        $this->assertContains('properties', $activityColumns);
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, string>
     */
    private function envValues(array $keys): array
    {
        $values = [];
        $contents = file_get_contents(base_path('.env'));

        foreach ($keys as $key) {
            preg_match('/^'.preg_quote($key, '/').'=(.*)$/m', (string) $contents, $matches);
            $values[$key] = trim($matches[1] ?? '', " \t\"'");
        }

        return $values;
    }
}
