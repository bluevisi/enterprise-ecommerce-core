<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;
use Throwable;

class OrderProcessingService
{
    public function __construct(private readonly PDO $pdo) {}

    /**
     * @param  array<array{sku: string, quantity: int}> $cartItems
     * @return array{order_reference: string, total: float, status: string}
     * @throws RuntimeException
     */
    public function processCheckout(int $customerId, array $cartItems, float $expectedTotal): array
    {
        $this->pdo->beginTransaction();

        try {
            $calculatedTotal = 0.0;
            $lockedProducts  = [];

            foreach ($cartItems as $item) {
                $sku      = $item['sku'];
                $quantity = (int) $item['quantity'];

                if ($quantity < 1) {
                    throw new RuntimeException("Invalid quantity for SKU {$sku}.");
                }

                $stmt = $this->pdo->prepare(
                    'SELECT id, price, stock_quantity FROM products WHERE sku = ? FOR UPDATE'
                );
                $stmt->execute([$sku]);
                $product = $stmt->fetch();

                if ($product === false) {
                    throw new RuntimeException("Product not found: {$sku}.");
                }

                if ($product['stock_quantity'] < $quantity) {
                    throw new RuntimeException(
                        "Insufficient stock for SKU {$sku}: requested {$quantity}, available {$product['stock_quantity']}."
                    );
                }

                $calculatedTotal        += (float) $product['price'] * $quantity;
                $lockedProducts[$sku]    = ['id' => $product['id'], 'quantity' => $quantity];
            }

            if (abs($calculatedTotal - $expectedTotal) > 0.01) {
                throw new RuntimeException(
                    "Total mismatch: expected {$expectedTotal}, calculated {$calculatedTotal}."
                );
            }

            $orderReference = $this->generateOrderReference();

            $insertOrder = $this->pdo->prepare(
                'INSERT INTO orders (order_reference, customer_id, total_amount, status) VALUES (?, ?, ?, ?)'
            );
            $insertOrder->execute([$orderReference, $customerId, $calculatedTotal, 'confirmed']);

            $decrementStock = $this->pdo->prepare(
                'UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?'
            );
            foreach ($lockedProducts as $product) {
                $decrementStock->execute([$product['quantity'], $product['id']]);
            }

            $this->pdo->commit();

            return [
                'order_reference' => $orderReference,
                'total'           => $calculatedTotal,
                'status'          => 'confirmed',
            ];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw new RuntimeException($e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    private function generateOrderReference(): string
    {
        return 'ORD-' . strtoupper(bin2hex(random_bytes(8)));
    }
}
