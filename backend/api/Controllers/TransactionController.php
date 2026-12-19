<?php

declare(strict_types=1);

namespace PocketPetals\Api\Controllers;

use PocketPetals\Api\JsonResponse;
use PocketPetals\Backend\Models\Transaction;
use PocketPetals\Backend\Services\TransactionService;
use UnexpectedValueException;

final class TransactionController
{
    public function __construct(private readonly TransactionService $service)
    {
    }

    public function create(
        ?string $accessToken,
        ?array $body,
        array $query = []
    ): JsonResponse
    {
        $this->service->create($body ?? [], $accessToken ?? '');

        return JsonResponse::success(['message' => 'Transaction created.'], 201);
    }

    public function index(
        ?string $accessToken,
        ?array $body,
        array $query = []
    ): JsonResponse
    {
        $userId = $query['user_id'] ?? null;
        if ($userId !== null) {
            if (!is_string($userId) || trim($userId) === '') {
                throw new UnexpectedValueException('user_id must be a non-empty string.');
            }
            $transactions = $this->service->getForUser($userId, $accessToken ?? '');
        } else {
            $transactions = $this->service->getAll($accessToken ?? '');
        }

        return JsonResponse::success(array_map(
            static fn (Transaction $transaction): array => $transaction->toArray(),
            $transactions
        ));
    }

    public function updateStatus(
        string $id,
        ?string $accessToken,
        ?array $body,
        array $query = []
    ): JsonResponse {
        $status = $body['status'] ?? null;
        if (!is_string($status) || !in_array($status, Transaction::VALID_STATUSES, true)) {
            throw new UnexpectedValueException('Transaction status is invalid.');
        }

        $transactions = $this->service->getAll($accessToken ?? '');
        $exists = false;
        foreach ($transactions as $transaction) {
            if ((string) ($transaction->toArray()['id'] ?? '') === $id) {
                $exists = true;
                break;
            }
        }
        if (!$exists) {
            throw new \InvalidArgumentException('The transaction was not found.');
        }

        $this->service->updateStatus($id, $status, $accessToken ?? '');
        return JsonResponse::success(['message' => 'Transaction status updated.']);
    }
}
