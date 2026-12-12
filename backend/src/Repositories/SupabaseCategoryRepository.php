<?php

declare(strict_types=1);

namespace PocketPetals\Backend\Repositories;

use PocketPetals\Backend\Contracts\CategoryRepositoryInterface;
use PocketPetals\Backend\Infrastructure\SupabaseRestClient;

final class SupabaseCategoryRepository implements CategoryRepositoryInterface
{
    public function __construct(
        private readonly SupabaseRestClient $client
    ) {
    }

    public function findAll(string $accessToken): array
    {
        return $this->client->requestList(
            '/rest/v1/categories?select=id,name,description,created_at&order=created_at.asc',
            $accessToken
        );
    }

    public function find(string $id, string $accessToken): ?array
    {
        $rows = $this->client->requestList(
            '/rest/v1/categories?' . http_build_query([
                'select' => 'id,name,description',
                'id' => 'eq.' . $id,
                'limit' => '1',
            ], '', '&', PHP_QUERY_RFC3986),
            $accessToken
        );

        return $rows[0] ?? null;
    }

    public function create(array $attributes, string $accessToken): void
    {
        $this->client->request(
            '/rest/v1/categories',
            'POST',
            $attributes,
            $accessToken
        );
    }

    public function update(
        string $id,
        array $attributes,
        string $accessToken
    ): void {
        $this->client->request(
            '/rest/v1/categories?' . http_build_query([
                'id' => 'eq.' . $id,
            ], '', '&', PHP_QUERY_RFC3986),
            'PATCH',
            $attributes,
            $accessToken
        );
    }

    public function countProducts(string $id, string $accessToken): int
    {
        $rows = $this->client->requestList(
            '/rest/v1/products?' . http_build_query([
                'select' => 'id',
                'category_id' => 'eq.' . $id,
            ], '', '&', PHP_QUERY_RFC3986),
            $accessToken
        );

        return count($rows);
    }

    public function delete(string $id, string $accessToken): void
    {
        $this->client->request(
            '/rest/v1/categories?' . http_build_query([
                'id' => 'eq.' . $id,
            ], '', '&', PHP_QUERY_RFC3986),
            'DELETE',
            accessToken: $accessToken
        );
    }
}
