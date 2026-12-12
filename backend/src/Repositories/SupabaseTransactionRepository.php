<?php

declare(strict_types=1);

namespace PocketPetals\Backend\Repositories;

use PocketPetals\Backend\Contracts\TransactionRepositoryInterface;
use PocketPetals\Backend\Infrastructure\SupabaseRestClient;
use RuntimeException;

final class SupabaseTransactionRepository implements TransactionRepositoryInterface
{
    public function __construct(
        private readonly SupabaseRestClient $client
    ) {
    }

    public function create(array $attributes, string $accessToken): void
    {
        $this->client->request(
            '/rest/v1/transactions',
            'POST',
            $attributes,
            $accessToken
        );
    }

    public function findForUser(string $userId, string $accessToken): array
    {
        $query = http_build_query([
            'select' => '*',
            'user_id' => 'eq.' . $userId,
            'order' => 'created_at.desc',
        ], '', '&', PHP_QUERY_RFC3986);

        return $this->client->requestList(
            '/rest/v1/transactions?' . $query,
            $accessToken
        );
    }

    public function findAll(string $accessToken): array
    {
        $query = http_build_query([
            'select' => '*',
            'order' => 'created_at.desc',
        ], '', '&', PHP_QUERY_RFC3986);

        return $this->client->requestList(
            '/rest/v1/transactions?' . $query,
            $accessToken
        );
    }

    public function updateStatus(
        string $transactionId,
        string $status,
        string $accessToken
    ): void {
        if (trim($transactionId) === '') {
            throw new RuntimeException('A transaction id is required.');
        }

        $query = http_build_query([
            'id' => 'eq.' . $transactionId,
        ], '', '&', PHP_QUERY_RFC3986);

        $this->client->request(
            '/rest/v1/transactions?' . $query,
            'PATCH',
            ['status' => $status],
            $accessToken
        );
    }
}
