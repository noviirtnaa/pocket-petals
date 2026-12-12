<?php

declare(strict_types=1);

use PocketPetals\Backend\Infrastructure\SupabaseRestClient;
use PocketPetals\Backend\Repositories\SupabaseProductRepository;
use PocketPetals\Backend\Services\ProductService;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$supabaseUrl = getenv('SUPABASE_URL');
$apiKey = getenv('SUPABASE_ANON_KEY');

if ($supabaseUrl === false || $apiKey === false) {
    fwrite(
        STDERR,
        "Set SUPABASE_URL and SUPABASE_ANON_KEY before running this demo. "
        . "PHP does not load the .env file automatically.\n"
    );
    exit(1);
}

if (
    str_contains($supabaseUrl, '<')
    || str_contains($supabaseUrl, '>')
    || str_contains($apiKey, '<')
    || str_contains($apiKey, '>')
) {
    fwrite(
        STDERR,
        "Replace the example placeholders with your actual Supabase URL and anon key. "
        . "Do not include angle brackets.\n"
    );
    exit(1);
}

$client = new SupabaseRestClient($supabaseUrl, $apiKey);
$repository = new SupabaseProductRepository($client);
$service = new ProductService($repository);
$products = array_map(
    static fn ($product): array => $product->toArray(),
    $service->getActiveProducts()
);

echo json_encode(
    $products,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
), PHP_EOL;
