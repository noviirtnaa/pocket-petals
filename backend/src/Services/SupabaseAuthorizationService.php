<?php

declare(strict_types=1);

namespace PocketPetals\Backend\Services;

use PocketPetals\Backend\Contracts\AuthorizationServiceInterface;
use PocketPetals\Backend\Infrastructure\SupabaseAuthClient;
use PocketPetals\Backend\Infrastructure\SupabaseRestClient;

final class SupabaseAuthorizationService implements AuthorizationServiceInterface
{
    public function __construct(
        private readonly SupabaseAuthClient $authClient,
        private readonly SupabaseRestClient $restClient
    ) {
    }

    public function getUserId(string $accessToken): ?string
    {
        return $this->authClient->getUserId($accessToken);
    }

    public function getRole(string $accessToken): ?string
    {
        $userId = $this->getUserId($accessToken);
        if ($userId === null) {
            return null;
        }

        $query = http_build_query([
            'select' => 'role',
            'id' => 'eq.' . $userId,
            'limit' => '1',
        ], '', '&', PHP_QUERY_RFC3986);
        $profiles = $this->restClient->requestList(
            '/rest/v1/profiles?' . $query,
            $accessToken
        );

        $role = $profiles[0]['role'] ?? null;
        return is_string($role) ? $role : null;
    }
}