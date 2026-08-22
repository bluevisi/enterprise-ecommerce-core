<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Config\Database;
use App\Services\OrderProcessingService;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'Method Not Allowed.']);
    exit;
}

$raw  = (string) file_get_contents('php://input');
$data = json_decode($raw, true);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
    http_response_code(400);
    echo json_encode(['error' => 'Request body must be valid JSON.']);
    exit;
}

$customerId = $data['customer_id'] ?? null;
$items      = $data['items']       ?? null;
$total      = $data['total']       ?? null;

if (!is_int($customerId) || $customerId < 1) {
    http_response_code(422);
    echo json_encode(['error' => '"customer_id" must be a positive integer.']);
    exit;
}

if (!is_array($items) || $items === []) {
    http_response_code(422);
    echo json_encode(['error' => '"items" must be a non-empty array.']);
    exit;
}

foreach ($items as $index => $item) {
    if (
        !is_array($item)
        || !isset($item['sku'], $item['quantity'])
        || !is_string($item['sku'])
        || $item['sku'] === ''
        || !is_int($item['quantity'])
    ) {
        http_response_code(422);
        echo json_encode(['error' => "Item at index {$index} must have a non-empty string \"sku\" and integer \"quantity\"."]);
        exit;
    }
}

if (!is_int($total) && !is_float($total)) {
    http_response_code(422);
    echo json_encode(['error' => '"total" must be a numeric value.']);
    exit;
}

try {
    $service = new OrderProcessingService(Database::getInstance());
    $order   = $service->processCheckout($customerId, $items, (float) $total);

    http_response_code(201);
    echo json_encode(['order' => $order]);
} catch (RuntimeException $e) {
    http_response_code(422);
    echo json_encode(['error' => $e->getMessage()]);
} catch (Throwable) {
    http_response_code(500);
    echo json_encode(['error' => 'An unexpected error occurred.']);
}
