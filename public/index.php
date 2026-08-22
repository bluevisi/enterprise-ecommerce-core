<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Config\Database;
use App\Services\OrderProcessingService;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed. Use POST.']);
    exit;
}

$body = file_get_contents('php://input');
$data = json_decode($body, true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON body.']);
    exit;
}

$customerId = $data['customer_id'] ?? null;
$items      = $data['items']       ?? null;
$total      = $data['total']       ?? null;

if (!is_int($customerId) || $customerId < 1) {
    http_response_code(422);
    echo json_encode(['error' => 'Field "customer_id" must be a positive integer.']);
    exit;
}

if (!is_array($items) || count($items) === 0) {
    http_response_code(422);
    echo json_encode(['error' => 'Field "items" must be a non-empty array.']);
    exit;
}

foreach ($items as $item) {
    if (!isset($item['sku'], $item['quantity']) || !is_string($item['sku']) || !is_int($item['quantity'])) {
        http_response_code(422);
        echo json_encode(['error' => 'Each item must have a string "sku" and integer "quantity".']);
        exit;
    }
}

if (!is_float($total) && !is_int($total)) {
    http_response_code(422);
    echo json_encode(['error' => 'Field "total" must be a numeric value.']);
    exit;
}

try {
    $pdo     = Database::getInstance();
    $service = new OrderProcessingService($pdo);
    $result  = $service->processCheckout($customerId, $items, (float) $total);

    http_response_code(201);
    echo json_encode(['success' => true, 'order' => $result]);
} catch (RuntimeException $e) {
    http_response_code(422);
    echo json_encode(['error' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error.']);
}
