<?php

declare(strict_types=1);

namespace PocketPetals\Backend\Services;

use DomainException;
use InvalidArgumentException;
use PocketPetals\Backend\Contracts\CategoryRepositoryInterface;
use PocketPetals\Backend\Models\Category;

final class CategoryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository
    ) {
    }

    /**
     * @return list<Category>
     */
    public function getAll(string $accessToken): array
    {
        $this->requireAccessToken($accessToken);

        return array_map(
            static fn (array $category): Category => Category::fromArray($category),
            $this->categoryRepository->findAll($accessToken)
        );
    }

    public function get(string $id, string $accessToken): Category
    {
        $this->requireAccessToken($accessToken);
        $this->requireId($id);
        $category = $this->categoryRepository->find($id, $accessToken);

        if ($category === null) {
            throw new InvalidArgumentException('The category was not found.');
        }

        return Category::fromArray($category);
    }

    public function create(array $attributes, string $accessToken): void
    {
        $this->requireAccessToken($accessToken);
        $category = Category::fromAdminInput($attributes);
        $this->categoryRepository->create(
            $category->toArray(),
            $accessToken
        );
    }

    public function update(
        string $id,
        array $attributes,
        string $accessToken
    ): void {
        $this->requireAccessToken($accessToken);
        $this->requireId($id);
        $category = Category::fromAdminInput($attributes);
        $this->categoryRepository->update(
            $id,
            $category->toArray(),
            $accessToken
        );
    }

    public function countProducts(string $id, string $accessToken): int
    {
        $this->requireAccessToken($accessToken);
        $this->requireId($id);

        return $this->categoryRepository->countProducts($id, $accessToken);
    }

    public function delete(string $id, string $accessToken): void
    {
        $this->requireAccessToken($accessToken);
        $this->requireId($id);

        if ($this->categoryRepository->countProducts($id, $accessToken) > 0) {
            throw new DomainException(
                'A category cannot be deleted while products still use it.'
            );
        }

        $this->categoryRepository->delete($id, $accessToken);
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
            throw new InvalidArgumentException('A category id is required.');
        }
    }
}
