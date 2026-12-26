<?php

declare(strict_types=1);

use PocketPetals\Api\Controllers\CategoryController;
use PocketPetals\Api\Controllers\ProductController;
use PocketPetals\Api\Controllers\TransactionController;
use PocketPetals\Api\Router;
use PocketPetals\Backend\Contracts\AuthorizationServiceInterface;
use PocketPetals\Backend\Contracts\CategoryRepositoryInterface;
use PocketPetals\Backend\Contracts\ProductRepositoryInterface;
use PocketPetals\Backend\Contracts\TransactionRepositoryInterface;
use PocketPetals\Backend\Services\CategoryService;
use PocketPetals\Backend\Services\ProductService;
use PocketPetals\Backend\Services\TransactionService;

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'api'
    . DIRECTORY_SEPARATOR . 'bootstrap.php';

final class ApiTestProductRepository implements ProductRepositoryInterface
{
    /** @var list<array<string, mixed>> */
    public array $products = [];
    public ?string $failure = null;

    public function getActiveProducts(): array
    {
        $this->throwIfConfiguredToFail();
        return array_values(array_filter(
            $this->products,
            static fn (array $product): bool => $product['is_active'] ?? true
        ));
    }

    public function findAll(string $accessToken): array
    {
        $this->throwIfConfiguredToFail();
        return $this->products;
    }

    public function find(string $id, string $accessToken): ?array
    {
        foreach ($this->products as $product) {
            if ($product['id'] === $id) {
                return $product;
            }
        }
        return null;
    }

    public function create(array $attributes, string $accessToken): void
    {
        $this->products[] = ['id' => 'product-' . (count($this->products) + 1)]
            + $attributes;
    }

    public function update(string $id, array $attributes, string $accessToken): void
    {
        foreach ($this->products as &$product) {
            if ($product['id'] === $id) {
                $product = array_replace($product, $attributes);
                return;
            }
        }
        unset($product);
    }

    public function delete(string $id, string $accessToken): void
    {
        $this->products = array_values(array_filter(
            $this->products,
            static fn (array $product): bool => $product['id'] !== $id
        ));
    }

    private function throwIfConfiguredToFail(): void
    {
        if ($this->failure !== null) {
            throw new RuntimeException($this->failure);
        }
    }
}

final class ApiTestCategoryRepository implements CategoryRepositoryInterface
{
    /** @var list<array<string, mixed>> */
    public array $categories = [];
    public int $productCount = 0;

    public function findAll(string $accessToken): array
    {
        return $this->categories;
    }

    public function find(string $id, string $accessToken): ?array
    {
        foreach ($this->categories as $category) {
            if ($category['id'] === $id) {
                return $category;
            }
        }
        return null;
    }

    public function create(array $attributes, string $accessToken): void
    {
        $this->categories[] = ['id' => 'category-' . (count($this->categories) + 1)]
            + $attributes;
    }

    public function update(string $id, array $attributes, string $accessToken): void
    {
        foreach ($this->categories as &$category) {
            if ($category['id'] === $id) {
                $category = array_replace($category, $attributes);
                return;
            }
        }
        unset($category);
    }

    public function countProducts(string $id, string $accessToken): int
    {
        return $this->productCount;
    }

    public function delete(string $id, string $accessToken): void
    {
        $this->categories = array_values(array_filter(
            $this->categories,
            static fn (array $category): bool => $category['id'] !== $id
        ));
    }
}

final class ApiTestTransactionRepository implements TransactionRepositoryInterface
{
    /** @var list<array<string, mixed>> */
    public array $transactions = [];

    public function create(array $attributes, string $accessToken): void
    {
        $this->transactions[] = ['id' => count($this->transactions) + 1]
            + $attributes;
    }

    public function findForUser(string $userId, string $accessToken): array
    {
        return array_values(array_filter(
            $this->transactions,
            static fn (array $transaction): bool => ($transaction['user_id'] ?? null) === $userId
        ));
    }

    public function findAll(string $accessToken): array
    {
        return $this->transactions;
    }

    public function updateStatus(
        string $transactionId,
        string $status,
        string $accessToken
    ): void {
        foreach ($this->transactions as &$transaction) {
            if ((string) $transaction['id'] === $transactionId) {
                $transaction['status'] = $status;
                return;
            }
        }
        unset($transaction);
    }
}

final class ApiTestAuthorizationService implements AuthorizationServiceInterface
{
    public ?string $role = 'admin';
    public ?string $failure = null;
    public ?string $userId = 'user-1';

    public function getUserId(string $accessToken): ?string
    {
        if ($this->failure !== null) {
            throw new RuntimeException($this->failure);
        }

        return $this->userId;
    }

    public function getRole(string $accessToken): ?string
    {
        if ($this->failure !== null) {
            throw new RuntimeException($this->failure);
        }

        return $this->role;
    }
}

function apiAssertSame(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

function apiRequest(
    Router $router,
    string $method,
    string $uri,
    ?array $payload = null,
    bool $withToken = true
): \PocketPetals\Api\JsonResponse {
    $headers = $withToken ? ['Authorization' => 'Bearer test-token'] : [];
    $body = $payload === null
        ? ''
        : json_encode($payload, JSON_THROW_ON_ERROR);

    return $router->handle($method, $uri, $headers, $body);
}

$productRepository = new ApiTestProductRepository();
$categoryRepository = new ApiTestCategoryRepository();
$transactionRepository = new ApiTestTransactionRepository();
$authorization = new ApiTestAuthorizationService();
$router = new Router(
    new ProductController(new ProductService($productRepository)),
    new CategoryController(new CategoryService($categoryRepository)),
    new TransactionController(new TransactionService($transactionRepository)),
    $authorization
);

$productInput = [
    'category_id' => 'category-1',
    'name' => 'Helia',
    'flower_type' => 'Sunflower',
    'description' => '',
    'image_url' => 'https://example.test/helia.jpg',
    'mini_min' => 33000,
    'mini_max' => 45000,
    'medium_min' => 60000,
    'medium_max' => 85000,
    'jumbo_min' => 100000,
    'jumbo_max' => 149000,
];
$categoryInput = ['name' => 'Buket', 'description' => 'Koleksi buket'];
$transactionInput = [
    'user_id' => 'user-1',
    'order_code' => 'PP-123456',
    'product_name' => 'Helia',
    'product_size' => 'Small (S)',
    'price' => 33000,
    'customer_name' => 'Customer',
    'recipient_name' => 'Recipient',
    'order_date' => '2026-12-15',
    'delivery_method' => 'pickup',
    'bouquet_color' => 'Pink',
    'flower_color' => 'Yellow',
    'card_message' => '',
    'status' => 'menunggu_wa',
];

apiAssertSame(200, apiRequest($router, 'GET', '/api/products', withToken: false)->statusCode, 'Public products route failed.');
apiAssertSame(401, apiRequest($router, 'GET', '/api/admin/products', withToken: false)->statusCode, 'Admin products accepted a missing token.');
$authorization->role = 'customer';
$productsBeforeAdminAttempt = count($productRepository->products);
apiAssertSame(403, apiRequest($router, 'POST', '/api/admin/products', $productInput)->statusCode, 'Customer was allowed to create an admin product.');
apiAssertSame($productsBeforeAdminAttempt, count($productRepository->products), 'Rejected customer request changed products.');
apiAssertSame(403, apiRequest($router, 'POST', '/api/categories', $categoryInput)->statusCode, 'Customer was allowed to create a category.');
apiAssertSame(200, apiRequest($router, 'GET', '/api/categories')->statusCode, 'Customer could not read public categories.');
apiAssertSame(403, apiRequest($router, 'PATCH', '/api/categories/category-1', ['name' => 'Blocked'])->statusCode, 'Customer was allowed to update a category.');
apiAssertSame(403, apiRequest($router, 'GET', '/api/transactions')->statusCode, 'Customer was allowed to list all transactions.');
apiAssertSame(200, apiRequest($router, 'GET', '/api/transactions?user_id=user-1')->statusCode, 'Customer could not read own transactions.');
apiAssertSame(403, apiRequest($router, 'GET', '/api/transactions?user_id=user-2')->statusCode, 'Customer was allowed to request another user transactions.');
apiAssertSame(403, apiRequest($router, 'PATCH', '/api/transactions/1/status', ['status' => 'diproses'])->statusCode, 'Customer was allowed to update transaction status.');
$authorization->role = null;
apiAssertSame(401, apiRequest($router, 'GET', '/api/admin/products')->statusCode, 'Invalid user identity was accepted for admin products.');
$authorization->role = 'admin';
$authorization->failure = 'Could not connect to Supabase Auth.';
apiAssertSame(502, apiRequest($router, 'GET', '/api/admin/products')->statusCode, 'Authorization provider outage did not return 502.');
$authorization->failure = null;
$authorization->role = 'admin';
apiAssertSame(200, apiRequest($router, 'GET', '/api/admin/products')->statusCode, 'Admin product list failed.');
apiAssertSame(201, apiRequest($router, 'POST', '/api/admin/products', $productInput)->statusCode, 'Product create failed.');
apiAssertSame(200, apiRequest($router, 'GET', '/api/admin/products/product-1')->statusCode, 'Product detail failed.');
apiAssertSame(200, apiRequest(
    $router,
    'PATCH',
    '/api/admin/products/product-1',
    array_replace($productInput, ['name' => 'Helia Baru'])
)->statusCode, 'Product update failed.');
apiAssertSame(204, apiRequest($router, 'DELETE', '/api/admin/products/product-1')->statusCode, 'Product delete failed.');
apiAssertSame(404, apiRequest($router, 'GET', '/api/admin/products/absent')->statusCode, 'Missing product did not return 404.');

apiAssertSame(201, apiRequest($router, 'POST', '/api/categories', $categoryInput)->statusCode, 'Category create failed.');
apiAssertSame(200, apiRequest($router, 'GET', '/api/categories')->statusCode, 'Category list failed.');
apiAssertSame(200, apiRequest($router, 'GET', '/api/categories/category-1')->statusCode, 'Category detail failed.');
apiAssertSame(200, apiRequest(
    $router,
    'PATCH',
    '/api/categories/category-1',
    ['name' => 'Buket Baru']
)->statusCode, 'Category update failed.');
$categoryRepository->productCount = 1;
apiAssertSame(409, apiRequest($router, 'DELETE', '/api/categories/category-1')->statusCode, 'Category-in-use conflict failed.');
$categoryRepository->productCount = 0;
apiAssertSame(204, apiRequest($router, 'DELETE', '/api/categories/category-1')->statusCode, 'Category delete failed.');

apiAssertSame(201, apiRequest($router, 'POST', '/api/transactions', $transactionInput)->statusCode, 'Transaction create failed.');
apiAssertSame(200, apiRequest($router, 'GET', '/api/transactions')->statusCode, 'Transaction list failed.');
apiAssertSame(200, apiRequest($router, 'GET', '/api/transactions?user_id=user-1')->statusCode, 'User transaction list failed.');
apiAssertSame(200, apiRequest(
    $router,
    'PATCH',
    '/api/transactions/1/status',
    ['status' => 'diproses']
)->statusCode, 'Transaction status update failed.');

$badJsonResponse = $router->handle('POST', '/api/categories', ['Authorization' => 'Bearer test-token'], '');
apiAssertSame(400, $badJsonResponse->statusCode, 'Empty body did not return 400.');
apiAssertSame(422, apiRequest(
    $router,
    'POST',
    '/api/admin/products',
    array_replace($productInput, ['image_url' => 'not-a-url'])
)->statusCode, 'Invalid image URL did not return 422.');
apiAssertSame(422, apiRequest(
    $router,
    'PATCH',
    '/api/transactions/1/status',
    ['status' => 'unknown']
)->statusCode, 'Invalid transaction status did not return 422.');
apiAssertSame(405, apiRequest($router, 'PUT', '/api/categories')->statusCode, 'Unsupported method did not return 405.');
apiAssertSame(404, apiRequest($router, 'DELETE', '/api/transactions/1')->statusCode, 'Transaction delete route should not exist.');
$productRepository->failure = 'Supabase returned HTTP 401.';
apiAssertSame(401, apiRequest($router, 'GET', '/api/admin/products')->statusCode, 'Rejected Supabase token did not return 401.');
$productRepository->failure = 'Could not connect to Supabase.';
apiAssertSame(502, apiRequest($router, 'GET', '/api/admin/products')->statusCode, 'Supabase outage did not return 502.');
$productRepository->failure = null;

echo "API router tests passed.\n";
