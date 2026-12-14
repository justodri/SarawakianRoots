<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['error' => 'Use GET to browse products.']);
    exit;
}
require_once __DIR__ . '/../catalog/_data.php';
require_once __DIR__ . '/../catalog/_view.php';
try {
    $filters = catalogueFilters($_GET);
    $result = catalogueSearch($filters);
    ob_start();
    catalogueResults($result, $filters);
    $html = ob_get_clean();
    // Only expose the public product fields.
    foreach ($result['products'] as &$product) {
        unset($product['seller_user_id']);
    }
    unset($product);
    echo json_encode($result + ['html' => $html], JSON_INVALID_UTF8_SUBSTITUTE);
} catch (InvalidArgumentException $exception) {
    http_response_code(400);
    echo json_encode(['error' => $exception->getMessage()]);
} catch (Throwable $exception) {
    error_log('Catalogue request: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Unable to load products. Please try again.']);
}

