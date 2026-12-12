<?php

declare(strict_types=1);

namespace PocketPetals\Backend\Repositories;

use PocketPetals\Backend\Contracts\ProductRepositoryInterface;
use PocketPetals\Backend\Infrastructure\SupabaseRestClient;

final class SupabaseProductRepository implements ProductRepositoryInterface
{
    public function __construct(private readonly SupabaseRestClient $client)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getActiveProducts(): array
    {
        return $this->client->requestList(
            '/rest/v1/products?select=*&is_active=eq.true&order=created_at.desc'
        );
    }

    public function findAll(string $accessToken): array
    {
        return $this->client->requestList(
            '/rest/v1/products?select=*&order=created_at.desc',
            $accessToken
        );
    }

    public function find(string $id, string $accessToken): ?array
    {
        $rows = $this->client->requestList(
            '/rest/v1/products?' . http_build_query([
                'select' => '*',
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
            '/rest/v1/products',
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
            '/rest/v1/products?' . http_build_query([
                'id' => 'eq.' . $id,
            ], '', '&', PHP_QUERY_RFC3986),
            'PATCH',
            $attributes,
            $accessToken
        );
    }

    public function delete(string $id, string $accessToken): void
    {
        $this->client->request(
            '/rest/v1/products?' . http_build_query([
                'id' => 'eq.' . $id,
            ], '', '&', PHP_QUERY_RFC3986),
            'DELETE',
            accessToken: $accessToken
        );
    }
}
