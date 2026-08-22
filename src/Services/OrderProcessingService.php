<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use PDOException;
use RuntimeException;

class OrderProcessingService
{
    public function __construct(private readonly PDO $pdo) {}

    /**
     * @param  array<array{sku: string, quantity: int}> $cartItems
     * @return array{order_reference: string, total: float, status: string}
     */
    public function processCheckout(int $customerId, array $cartItems, float $expectedTotal): array
    {
        $this->pdo->beginTransaction();

        try {
            $calculatedTotal = 0.0;
            $lockedProducts  = [];

            $forUpdate = $this->pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $lockStmt  = $this->pdo->prepare(
                "SELECT id, price, stock_quantity FROM products WHERE sku = ?{$forUpdate}"
            );
            $updateStmt = $this->pdo->prepare(
                'UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?'
            );

            foreach ($cartItems as $item) {
                $sku      = $item['sku'];
                $quantity = (int) $item['quantity'];

                if ($quantity < 1) {
                    throw new RuntimeException("Invalid quantity for SKU {$sku}.");
                }

                $lockStmt->execute([$sku]);
                $product = $lockStmt->fetch();

                if ($product === false) {
                    throw new RuntimeException("Product not found: {$sku}.");
                }

                if ($product['stock_quantity'] < $quantity) {
                    throw new RuntimeException(
                        "Insufficient stock for SKU {$sku}: requested {$quantity}, available {$product['stock_quantity']}."
                    );
                }

                $calculatedTotal          += (float) $product['price'] * $quantity;
                $lockedProducts[$sku]      = ['id' => $product['id'], 'quantity' => $quantity];
            }

            if (abs($calculatedTotal - $expectedTotal) > 0.01) {
                throw new RuntimeException(
                    sprintf('Total mismatch: expected %.2f, calculated %.2f.', $expectedTotal, $calculatedTotal)
                );
            }

            $reference   = $this->generateOrderReference();
            $insertStmt  = $this->pdo->prepare(
                'INSERT INTO orders (order_reference, customer_id, total_amount, status) VALUES (?, ?, ?, ?)'
            );
            $insertStmt->execute([$reference, $customerId, $calculatedTotal, 'confirmed']);

            foreach ($lockedProducts as ['id' => $id, 'quantity' => $qty]) {
                $updateStmt->execute([$qty, $id]);
            }

            $this->pdo->commit();

            return [
                'order_reference' => $reference,
                'total'           => $calculatedTotal,
                'status'          => 'confirmed',
            ];
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            throw new RuntimeException('Database error during checkout.', 0, $e);
        } catch (RuntimeException $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function generateOrderReference(): string
    {
        return 'ORD-' . strtoupper(bin2hex(random_bytes(8)));
    }
}
