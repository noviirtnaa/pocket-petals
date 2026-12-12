<?php

declare(strict_types=1);

use PocketPetals\Backend\Contracts\TransactionRepositoryInterface;
use PocketPetals\Backend\Services\TransactionService;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

final class InMemoryTransactionRepository implements TransactionRepositoryInterface
{
    /**
     * @var list<array<string, mixed>>
     */
    private array $transactions = [];

    public function create(array $attributes, string $accessToken): void
    {
        $this->transactions[] = ['id' => 'transaction-' . (count($this->transactions) + 1)]
            + $attributes;
    }

    public function findForUser(string $userId, string $accessToken): array
    {
        return array_values(array_filter(
            $this->transactions,
            static fn (array $transaction): bool => ($transaction['user_id'] ?? null) === $userId
        ));
    }

    public function findAll(string $accessToken): array
    {
        return $this->transactions;
    }

    public function updateStatus(
        string $transactionId,
        string $status,
        string $accessToken
    ): void {
        foreach ($this->transactions as &$transaction) {
            if ($transaction['id'] === $transactionId) {
                $transaction['status'] = $status;
                return;
            }
        }
        unset($transaction);
    }
}

function assertSameValue(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

$repository = new InMemoryTransactionRepository();
$service = new TransactionService($repository);
$transaction = [
    'user_id' => 'user-1',
    'order_code' => 'PP-123456',
    'product_name' => 'Helia',
    'product_size' => 'Small (S)',
    'price' => 33000,
    'customer_name' => 'Customer',
    'recipient_name' => 'Recipient',
    'order_date' => '2026-12-15',
    'delivery_method' => 'pickup',
    'bouquet_color' => 'Pink',
    'flower_color' => 'Yellow',
    'card_message' => '',
    'status' => 'menunggu_wa',
];

$service->create($transaction, 'test-access-token');
$userTransactions = $service->getForUser('user-1', 'test-access-token');
assertSameValue(1, count($userTransactions), 'The user transaction was not returned.');
assertSameValue('PP-123456', $userTransactions[0]->orderCode(), 'The order code was not mapped.');

$service->updateStatus(
    $userTransactions[0]->id(),
    'diproses',
    'test-access-token'
);
$updatedTransactions = $service->getAll('test-access-token');
assertSameValue('diproses', $updatedTransactions[0]->status(), 'The status was not updated.');

try {
    $service->create(['order_code' => 'invalid'], 'test-access-token');
    throw new RuntimeException('Invalid transaction data was accepted.');
} catch (UnexpectedValueException) {
}

echo "Transaction service tests passed.\n";
