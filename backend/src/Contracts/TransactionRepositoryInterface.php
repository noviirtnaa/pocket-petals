<?php

declare(strict_types=1);

namespace PocketPetals\Backend\Contracts;

interface TransactionRepositoryInterface
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function create(array $attributes, string $accessToken): void;

    /**
     * @return list<array<string, mixed>>
     */
    public function findForUser(string $userId, string $accessToken): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function findAll(string $accessToken): array;

    public function updateStatus(
        string $transactionId,
        string $status,
        string $accessToken
    ): void;
}
