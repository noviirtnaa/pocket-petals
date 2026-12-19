<?php

declare(strict_types=1);

use PocketPetals\Api\JsonResponse;

require_once __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';

$projectRoot = dirname(__DIR__, 2);
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestPath = parse_url($requestUri, PHP_URL_PATH);

if (PHP_SAPI === 'cli-server'
    && is_string($requestPath)
    && !str_starts_with($requestPath, '/api/')
    && $requestPath !== '/api'
) {
    $staticPath = $projectRoot . DIRECTORY_SEPARATOR
        . str_replace('/', DIRECTORY_SEPARATOR, ltrim(rawurldecode($requestPath), '/'));
    if (is_file($staticPath)) {
        return false;
    }
}

$headers = function_exists('getallheaders') ? getallheaders() : [];
if (!is_array($headers)) {
    $headers = [];
}
if (!isset($headers['Authorization']) && isset($_SERVER['HTTP_AUTHORIZATION'])) {
    $headers['Authorization'] = $_SERVER['HTTP_AUTHORIZATION'];
}

try {
    $router = createPocketPetalsApiRouter();
    $response = $router->handle(
        $_SERVER['REQUEST_METHOD'] ?? 'GET',
        $requestUri,
        $headers,
        file_get_contents('php://input') ?: ''
    );
} catch (Throwable $exception) {
    error_log(sprintf(
        'Pocket Petals API bootstrap error: %s (%s)',
        $exception->getMessage(),
        $exception::class
    ));
    $response = JsonResponse::error(
        'configuration_error',
        'API belum dapat dikonfigurasi.',
        500
    );
}

$response->emit();
