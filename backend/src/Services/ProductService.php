<?php

declare(strict_types=1);

namespace PocketPetals\Backend\Services;

use InvalidArgumentException;
use PocketPetals\Backend\Contracts\ProductRepositoryInterface;
use PocketPetals\Backend\Models\Product;

final class ProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository
    ) {
    }

    /**
     * @return list<Product>
     */
    public function getActiveProducts(): array
    {
        return array_map(
            static fn (array $product): Product => Product::fromArray($product),
            $this->productRepository->getActiveProducts()
        );
    }

    /**
     * @return list<Product>
     */
    public function getAllForAdmin(string $accessToken): array
    {
        $this->requireAccessToken($accessToken);

        return array_map(
            static fn (array $product): Product => Product::fromArray($product),
            $this->productRepository->findAll($accessToken)
        );
    }

    public function getForAdmin(string $id, string $accessToken): Product
    {
        $this->requireAccessToken($accessToken);
        $this->requireId($id);
        $product = $this->productRepository->find($id, $accessToken);

        if ($product === null) {
            throw new InvalidArgumentException('The product was not found.');
        }

        return Product::fromArray($product);
    }

    public function createForAdmin(
        array $attributes,
        string $accessToken
    ): void {
        $this->requireAccessToken($accessToken);
        $product = Product::fromAdminInput($attributes);
        $this->productRepository->create($product->toArray(), $accessToken);
    }

    public function updateForAdmin(
        string $id,
        array $attributes,
        string $accessToken
    ): void {
        $this->requireAccessToken($accessToken);
        $this->requireId($id);
        $product = Product::fromAdminInput($attributes);
        $this->productRepository->update(
            $id,
            $product->toArray(),
            $accessToken
        );
    }

    public function deleteForAdmin(string $id, string $accessToken): void
    {
        $this->requireAccessToken($accessToken);
        $this->requireId($id);
        $this->productRepository->delete($id, $accessToken);
    }

    private function requireAccessToken(string $accessToken): void
    {
        if (trim($accessToken) === '') {
            throw new InvalidArgumentException('An access token is required.');
        }
    }

    private function requireId(string $id): void
    {
        if (trim($id) === '') {
            throw new InvalidArgumentException('A product id is required.');
        }
    }
}
