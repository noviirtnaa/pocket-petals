<?php

declare(strict_types=1);

namespace PocketPetals\Backend\Contracts;

interface CategoryRepositoryInterface
{
    /**
     * @return list<array<string, mixed>>
     */
    public function findAll(string $accessToken): array;

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $id, string $accessToken): ?array;

    /**
     * @param array<string, mixed> $attributes
     */
    public function create(array $attributes, string $accessToken): void;

    /**
     * @param array<string, mixed> $attributes
     */
    public function update(
        string $id,
        array $attributes,
        string $accessToken
    ): void;

    public function countProducts(string $id, string $accessToken): int;

    public function delete(string $id, string $accessToken): void;
}
