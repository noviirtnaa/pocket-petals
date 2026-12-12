<?php

declare(strict_types=1);

namespace PocketPetals\Backend\Contracts;

interface ProductRepositoryInterface
{
    /**
     * @return list<array<string, mixed>>
     */
    public function getActiveProducts(): array;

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

    public function delete(string $id, string $accessToken): void;
}
