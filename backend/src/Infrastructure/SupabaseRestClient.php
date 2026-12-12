<?php

declare(strict_types=1);

namespace PocketPetals\Backend\Infrastructure;

use InvalidArgumentException;
use JsonException;
use RuntimeException;

final class SupabaseRestClient
{
    private const CONNECT_TIMEOUT_SECONDS = 5;
    private const REQUEST_TIMEOUT_SECONDS = 15;

    public function __construct(
        private readonly string $supabaseUrl,
        private readonly string $apiKey
    ) {
        if (filter_var($supabaseUrl, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException('A valid Supabase URL is required.');
        }

        if (trim($apiKey) === '') {
            throw new InvalidArgumentException('A Supabase API key is required.');
        }
    }

    public function request(
        string $path,
        string $method = 'GET',
        ?array $payload = null,
        ?string $accessToken = null
    ): mixed {
        if (!str_starts_with($path, '/rest/v1/')) {
            throw new InvalidArgumentException('The Supabase REST path is invalid.');
        }

        $token = $accessToken ?? $this->apiKey;
        if (trim($token) === '') {
            throw new InvalidArgumentException('A Supabase access token is required.');
        }

        $headers = [
            'apikey: ' . $this->apiKey,
            'Authorization: Bearer ' . $token,
            'Accept: application/json',
        ];

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT_SECONDS,
            CURLOPT_TIMEOUT => self::REQUEST_TIMEOUT_SECONDS,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
        ];

        if ($payload !== null) {
            try {
                $body = json_encode($payload, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new RuntimeException(
                    'The Supabase request payload is not valid JSON.',
                    previous: $exception
                );
            }

            $headers[] = 'Content-Type: application/json';
            $headers[] = 'Prefer: return=minimal';
            $options[CURLOPT_POSTFIELDS] = $body;
        }

        $options[CURLOPT_HTTPHEADER] = $headers;
        $handle = curl_init(rtrim($this->supabaseUrl, '/') . $path);

        if ($handle === false) {
            throw new RuntimeException('Could not initialize the Supabase request.');
        }

        curl_setopt_array($handle, $options);
        $responseBody = curl_exec($handle);
        $statusCode = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($handle);
        curl_close($handle);

        if ($responseBody === false) {
            throw new RuntimeException(
                'Could not connect to Supabase: ' . $curlError
            );
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException(
                sprintf('Supabase returned HTTP %d.', $statusCode)
            );
        }

        if (trim($responseBody) === '') {
            return null;
        }

        try {
            return json_decode($responseBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException(
                'Supabase returned invalid JSON.',
                previous: $exception
            );
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function requestList(
        string $path,
        ?string $accessToken = null
    ): array {
        $rows = $this->request($path, accessToken: $accessToken);

        if (!is_array($rows) || !array_is_list($rows)) {
            throw new RuntimeException(
                'Supabase returned an unexpected list response format.'
            );
        }

        foreach ($rows as $row) {
            if (!is_array($row)) {
                throw new RuntimeException(
                    'Supabase returned an invalid record in the list.'
                );
            }
        }

        return $rows;
    }
}
