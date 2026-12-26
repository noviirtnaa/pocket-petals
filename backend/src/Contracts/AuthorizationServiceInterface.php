<?php

declare(strict_types=1);

namespace PocketPetals\Backend\Contracts;

interface AuthorizationServiceInterface
{
    public function getUserId(string $accessToken): ?string;

    public function getRole(string $accessToken): ?string;
}