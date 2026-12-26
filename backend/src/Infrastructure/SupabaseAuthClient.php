<?php

declare(strict_types=1);

namespace PocketPetals\Backend\Infrastructure;

use JsonException;
use RuntimeException;

final class SupabaseAuthClient
{
    private const CONNECT_TIMEOUT_SECONDS = 5;
    private const REQUEST_TIMEOUT_SECONDS = 10;

    public function __construct(
        private readonly string $supabaseUrl,
        private readonly string $apiKey
    ) {
    }

    public function getUserId(string $accessToken): ?string
    {
        $handle = curl_init(rtrim($this->supabaseUrl, '/') . '/auth/v1/user');
        if ($handle === false) {
            throw new RuntimeException('Could not initialize the Supabase Auth request.');
        }

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT_SECONDS,
            CURLOPT_TIMEOUT => self::REQUEST_TIMEOUT_SECONDS,
            CURLOPT_HTTPHEADER => [
                'apikey: ' . $this->apiKey,
                'Authorization: Bearer ' . $accessToken,
                'Accept: application/json',
            ],
        ]);

        $responseBody = curl_exec($handle);
        $statusCode = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($handle);
        curl_close($handle);

        if ($responseBody === false) {
            throw new RuntimeException(
                'Could not verify the Supabase access token: ' . $curlError
            );
        }

        if ($statusCode === 401 || $statusCode === 403) {
            return null;
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException(
                sprintf('Supabase Auth returned HTTP %d.', $statusCode)
            );
        }

        try {
            $user = json_decode($responseBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException(
                'Supabase Auth returned invalid JSON.',
                previous: $exception
            );
        }

        $userId = is_array($user) ? ($user['id'] ?? null) : null;
        return is_string($userId) && trim($userId) !== '' ? $userId : null;
    }
}