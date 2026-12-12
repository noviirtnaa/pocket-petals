<?php

declare(strict_types=1);

use PocketPetals\Backend\Contracts\CategoryRepositoryInterface;
use PocketPetals\Backend\Contracts\ProductRepositoryInterface;
use PocketPetals\Backend\Services\CategoryService;
use PocketPetals\Backend\Services\ProductService;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

final class InMemoryProductRepository implements ProductRepositoryInterface
{
    /**
     * @var list<array<string, mixed>>
     */
    private array $products = [];

    public function getActiveProducts(): array
    {
        return $this->products;
    }

    public function findAll(string $accessToken): array
    {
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

    public function update(
        string $id,
        array $attributes,
        string $accessToken
    ): void {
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
}

final class InMemoryCategoryRepository implements CategoryRepositoryInterface
{
    /**
     * @var list<array<string, mixed>>
     */
    private array $categories = [];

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

    public function update(
        string $id,
        array $attributes,
        string $accessToken
    ): void {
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

function assertSameValue(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

function expectInvalidInput(callable $operation, string $message): void
{
    try {
        $operation();
    } catch (UnexpectedValueException) {
        return;
    }

    throw new RuntimeException($message);
}

function expectDomainFailure(callable $operation, string $message): void
{
    try {
        $operation();
    } catch (DomainException) {
        return;
    }

    throw new RuntimeException($message);
}

$productRepository = new InMemoryProductRepository();
$productService = new ProductService($productRepository);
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

$productService->createForAdmin($productInput, 'test-access-token');
$activeProducts = $productService->getActiveProducts();
assertSameValue(1, count($activeProducts), 'The existing active product query regressed.');
$products = $productService->getAllForAdmin('test-access-token');
assertSameValue(1, count($products), 'The product was not returned.');
assertSameValue('Helia', $productService->getForAdmin(
    'product-1',
    'test-access-token'
)->name(), 'The product name was not mapped.');

$productService->updateForAdmin(
    'product-1',
    array_replace($productInput, ['name' => 'Helia Updated']),
    'test-access-token'
);
assertSameValue(
    'Helia Updated',
    $productService->getForAdmin('product-1', 'test-access-token')->name(),
    'The product was not updated.'
);
$productService->deleteForAdmin('product-1', 'test-access-token');
assertSameValue(0, count($productService->getAllForAdmin('test-access-token')), 'The product was not deleted.');

expectInvalidInput(
    static fn () => $productService->createForAdmin(
        array_replace($productInput, ['mini_min' => 50000, 'mini_max' => 40000]),
        'test-access-token'
    ),
    'Invalid product prices were accepted.'
);

$categoryRepository = new InMemoryCategoryRepository();
$categoryService = new CategoryService($categoryRepository);
$categoryService->create(
    ['name' => 'Buket', 'description' => 'Koleksi buket'],
    'test-access-token'
);
assertSameValue(1, count($categoryService->getAll('test-access-token')), 'The category was not returned.');
assertSameValue(
    'Buket',
    $categoryService->get('category-1', 'test-access-token')->name(),
    'The category name was not mapped.'
);

$categoryService->update(
    'category-1',
    ['name' => 'Buket Bunga', 'description' => 'Koleksi buket'],
    'test-access-token'
);
assertSameValue(
    'Buket Bunga',
    $categoryService->get('category-1', 'test-access-token')->name(),
    'The category was not updated.'
);
assertSameValue(
    0,
    $categoryService->countProducts('category-1', 'test-access-token'),
    'The category product count was not returned.'
);
$categoryRepository->productCount = 1;
expectDomainFailure(
    static fn () => $categoryService->delete('category-1', 'test-access-token'),
    'A category used by products was deleted.'
);
assertSameValue(1, count($categoryService->getAll('test-access-token')), 'A category in use was removed.');
$categoryRepository->productCount = 0;
$categoryService->delete('category-1', 'test-access-token');
assertSameValue(0, count($categoryService->getAll('test-access-token')), 'The category was not deleted.');

expectInvalidInput(
    static fn () => $categoryService->create(
        ['name' => '  '],
        'test-access-token'
    ),
    'An empty category name was accepted.'
);

echo "Admin catalog service tests passed.\n";
