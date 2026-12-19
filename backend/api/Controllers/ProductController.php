<?php

declare(strict_types=1);

namespace PocketPetals\Api\Controllers;

use PocketPetals\Api\JsonResponse;
use PocketPetals\Backend\Models\Product;
use PocketPetals\Backend\Services\ProductService;
use UnexpectedValueException;

final class ProductController
{
    public function __construct(private readonly ProductService $service)
    {
    }

    public function publicIndex(
        ?string $accessToken = null,
        ?array $body = null,
        array $query = []
    ): JsonResponse
    {
        return JsonResponse::success($this->serializeProducts(
            $this->service->getActiveProducts()
        ));
    }

    public function adminIndex(?string $accessToken, ?array $body, array $query = []): JsonResponse
    {
        return JsonResponse::success($this->serializeProducts(
            $this->service->getAllForAdmin($accessToken ?? '')
        ));
    }

    public function show(
        string $id,
        ?string $accessToken,
        ?array $body,
        array $query = []
    ): JsonResponse
    {
        $product = $this->service->getForAdmin($id, $accessToken ?? '');
        return JsonResponse::success($product->toArray());
    }

    public function create(
        ?string $accessToken,
        ?array $body,
        array $query = []
    ): JsonResponse
    {
        $this->validateImageUrl($body ?? []);
        $this->service->createForAdmin($body ?? [], $accessToken ?? '');

        return JsonResponse::success(['message' => 'Product created.'], 201);
    }

    public function update(
        string $id,
        ?string $accessToken,
        ?array $body,
        array $query = []
    ): JsonResponse {
        $this->service->getForAdmin($id, $accessToken ?? '');
        $this->validateImageUrl($body ?? []);
        $this->service->updateForAdmin($id, $body ?? [], $accessToken ?? '');

        return JsonResponse::success(['message' => 'Product updated.']);
    }

    public function delete(
        string $id,
        ?string $accessToken,
        ?array $body,
        array $query = []
    ): JsonResponse {
        $this->service->getForAdmin($id, $accessToken ?? '');
        $this->service->deleteForAdmin($id, $accessToken ?? '');

        return JsonResponse::noContent();
    }

    /**
     * @param list<Product> $products
     * @return list<array<string, mixed>>
     */
    private function serializeProducts(array $products): array
    {
        return array_map(
            static fn (Product $product): array => $product->toArray(),
            $products
        );
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function validateImageUrl(array $attributes): void
    {
        if (!array_key_exists('image_url', $attributes)
            || $attributes['image_url'] === null
            || $attributes['image_url'] === ''
        ) {
            return;
        }

        if (!is_string($attributes['image_url'])
            || filter_var($attributes['image_url'], FILTER_VALIDATE_URL) === false
        ) {
            throw new UnexpectedValueException('Product image_url must be a valid URL.');
        }
    }
}
