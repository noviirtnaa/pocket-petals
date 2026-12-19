<?php

declare(strict_types=1);

namespace PocketPetals\Api\Controllers;

use PocketPetals\Api\JsonResponse;
use PocketPetals\Backend\Models\Category;
use PocketPetals\Backend\Services\CategoryService;

final class CategoryController
{
    public function __construct(private readonly CategoryService $service)
    {
    }

    public function index(?string $accessToken, ?array $body, array $query = []): JsonResponse
    {
        return JsonResponse::success($this->serializeCategories(
            $this->service->getAll($accessToken ?? '')
        ));
    }

    public function show(
        string $id,
        ?string $accessToken,
        ?array $body,
        array $query = []
    ): JsonResponse
    {
        return JsonResponse::success(
            $this->service->get($id, $accessToken ?? '')->toArray()
        );
    }

    public function create(
        ?string $accessToken,
        ?array $body,
        array $query = []
    ): JsonResponse
    {
        $this->service->create($body ?? [], $accessToken ?? '');

        return JsonResponse::success(['message' => 'Category created.'], 201);
    }

    public function update(
        string $id,
        ?string $accessToken,
        ?array $body,
        array $query = []
    ): JsonResponse {
        $this->service->get($id, $accessToken ?? '');
        $this->service->update($id, $body ?? [], $accessToken ?? '');

        return JsonResponse::success(['message' => 'Category updated.']);
    }

    public function delete(
        string $id,
        ?string $accessToken,
        ?array $body,
        array $query = []
    ): JsonResponse {
        $this->service->get($id, $accessToken ?? '');
        $this->service->delete($id, $accessToken ?? '');

        return JsonResponse::noContent();
    }

    /**
     * @param list<Category> $categories
     * @return list<array<string, mixed>>
     */
    private function serializeCategories(array $categories): array
    {
        return array_map(
            static fn (Category $category): array => $category->toArray(),
            $categories
        );
    }
}
