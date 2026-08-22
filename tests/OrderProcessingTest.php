<?php

declare(strict_types=1);

namespace Tests;

use App\Services\OrderProcessingService;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class OrderProcessingTest extends TestCase
{
    private PDO $pdo;
    private OrderProcessingService $service;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        $this->pdo->exec('
            CREATE TABLE products (
                id             INTEGER PRIMARY KEY AUTOINCREMENT,
                sku            TEXT    NOT NULL UNIQUE,
                name           TEXT    NOT NULL,
                price          REAL    NOT NULL,
                stock_quantity INTEGER NOT NULL DEFAULT 0
            )
        ');

        $this->pdo->exec("
            CREATE TABLE orders (
                id              INTEGER PRIMARY KEY AUTOINCREMENT,
                order_reference TEXT    NOT NULL UNIQUE,
                customer_id     INTEGER NOT NULL,
                total_amount    REAL    NOT NULL,
                status          TEXT    NOT NULL DEFAULT 'confirmed',
                created_at      TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $this->pdo->exec("
            INSERT INTO products (sku, name, price, stock_quantity) VALUES
                ('SKU-001', 'Headphones', 149.99, 10),
                ('SKU-002', 'Keyboard',    89.99,  5)
        ");

        $this->service = new OrderProcessingService($this->pdo);
    }

    public function testSuccessfulCheckoutDecrementsStock(): void
    {
        $cartItems     = [
            ['sku' => 'SKU-001', 'quantity' => 2],
            ['sku' => 'SKU-002', 'quantity' => 1],
        ];
        $expectedTotal = (149.99 * 2) + (89.99 * 1);

        $result = $this->service->processCheckout(42, $cartItems, $expectedTotal);

        $this->assertStringStartsWith('ORD-', $result['order_reference']);
        $this->assertEqualsWithDelta($expectedTotal, $result['total'], 0.01);
        $this->assertSame('confirmed', $result['status']);

        $row = $this->pdo->query("SELECT stock_quantity FROM products WHERE sku = 'SKU-001'")->fetch();
        $this->assertSame(8, (int) $row['stock_quantity']);

        $row = $this->pdo->query("SELECT stock_quantity FROM products WHERE sku = 'SKU-002'")->fetch();
        $this->assertSame(4, (int) $row['stock_quantity']);
    }

    public function testInsufficientStockThrowsAndRollsBack(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/Insufficient stock/');

        $this->service->processCheckout(1, [['sku' => 'SKU-002', 'quantity' => 100]], 8999.0);
    }

    public function testStockIsUnchangedAfterFailedCheckout(): void
    {
        try {
            $this->service->processCheckout(1, [['sku' => 'SKU-002', 'quantity' => 100]], 8999.0);
        } catch (RuntimeException) {
            // expected
        }

        $row = $this->pdo->query("SELECT stock_quantity FROM products WHERE sku = 'SKU-002'")->fetch();
        $this->assertSame(5, (int) $row['stock_quantity']);
    }

    public function testTotalMismatchThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/Total mismatch/');

        $this->service->processCheckout(1, [['sku' => 'SKU-001', 'quantity' => 1]], 999.99);
    }

    public function testUnknownSkuThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/Product not found/');

        $this->service->processCheckout(1, [['sku' => 'DOES-NOT-EXIST', 'quantity' => 1]], 10.0);
    }
}
