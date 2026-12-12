<?php

declare(strict_types=1);

namespace PocketPetals\Backend\Services;

use InvalidArgumentException;
use PocketPetals\Backend\Contracts\TransactionRepositoryInterface;
use PocketPetals\Backend\Models\Transaction;

final class TransactionService
{
    public function __construct(
        private readonly TransactionRepositoryInterface $transactionRepository
    ) {
    }

    public function create(array $attributes, string $accessToken): void
    {
        $this->requireAccessToken($accessToken);
        $transaction = Transaction::fromArray($attributes);
        $this->transactionRepository->create(
            $transaction->toArray(),
            $accessToken
        );
    }

    /**
     * @return list<Transaction>
     */
    public function getForUser(string $userId, string $accessToken): array
    {
        $this->requireAccessToken($accessToken);

        if (trim($userId) === '') {
            throw new InvalidArgumentException('A user id is required.');
        }

        return $this->mapTransactions(
            $this->transactionRepository->findForUser($userId, $accessToken)
        );
    }

    /**
     * @return list<Transaction>
     */
    public function getAll(string $accessToken): array
    {
        $this->requireAccessToken($accessToken);

        return $this->mapTransactions(
            $this->transactionRepository->findAll($accessToken)
        );
    }

    public function updateStatus(
        string $transactionId,
        string $status,
        string $accessToken
    ): void {
        $this->requireAccessToken($accessToken);

        if (trim($transactionId) === '') {
            throw new InvalidArgumentException('A transaction id is required.');
        }

        if (!in_array($status, Transaction::VALID_STATUSES, true)) {
            throw new InvalidArgumentException('The transaction status is invalid.');
        }

        $this->transactionRepository->updateStatus(
            $transactionId,
            $status,
            $accessToken
        );
    }

    private function requireAccessToken(string $accessToken): void
    {
        if (trim($accessToken) === '') {
            throw new InvalidArgumentException('An access token is required.');
        }
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<Transaction>
     */
    private function mapTransactions(array $rows): array
    {
        return array_map(
            static fn (array $attributes): Transaction => Transaction::fromArray($attributes),
            $rows
        );
    }
}
