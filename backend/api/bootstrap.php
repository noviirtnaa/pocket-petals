<?php

declare(strict_types=1);

use PocketPetals\Api\Controllers\CategoryController;
use PocketPetals\Api\Controllers\ProductController;
use PocketPetals\Api\Controllers\TransactionController;
use PocketPetals\Api\Router;
use PocketPetals\Backend\Infrastructure\SupabaseAuthClient;
use PocketPetals\Backend\Infrastructure\SupabaseRestClient;
use PocketPetals\Backend\Repositories\SupabaseCategoryRepository;
use PocketPetals\Backend\Repositories\SupabaseProductRepository;
use PocketPetals\Backend\Repositories\SupabaseTransactionRepository;
use PocketPetals\Backend\Services\CategoryService;
use PocketPetals\Backend\Services\ProductService;
use PocketPetals\Backend\Services\SupabaseAuthorizationService;
use PocketPetals\Backend\Services\TransactionService;
$apiDirectory = __DIR__;
$backendSourceDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src';

spl_autoload_register(
    static function (string $class) use ($apiDirectory, $backendSourceDirectory): void {
        $namespaces = [
            'PocketPetals\\Api\\' => $apiDirectory,
            'PocketPetals\\Backend\\' => $backendSourceDirectory,
        ];

        foreach ($namespaces as $prefix => $directory) {
            if (!str_starts_with($class, $prefix)) {
                continue;
            }

            $relativeClass = substr($class, strlen($prefix));
            $file = $directory . DIRECTORY_SEPARATOR
                . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass)
                . '.php';

            if (is_file($file)) {
                require_once $file;
            }
            return;
        }
    }
);

function createPocketPetalsApiRouter(): Router
{
    $supabaseUrl = getenv('SUPABASE_URL');
    $supabaseKey = getenv('SUPABASE_ANON_KEY');
    if (!is_string($supabaseUrl) || trim($supabaseUrl) === ''
        || !is_string($supabaseKey) || trim($supabaseKey) === ''
    ) {
        throw new RuntimeException('SUPABASE_URL and SUPABASE_ANON_KEY are required.');
    }

    $client = new SupabaseRestClient($supabaseUrl, $supabaseKey);
    $authorization = new SupabaseAuthorizationService(
        new SupabaseAuthClient($supabaseUrl, $supabaseKey),
        $client
    );

    return new Router(
        new ProductController(new ProductService(new SupabaseProductRepository($client))),
        new CategoryController(new CategoryService(new SupabaseCategoryRepository($client))),
        new TransactionController(new TransactionService(new SupabaseTransactionRepository($client))),
        $authorization
    );
}
