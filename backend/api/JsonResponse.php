<?php

declare(strict_types=1);

namespace PocketPetals\Api;

use JsonException;

final class JsonResponse
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly int $statusCode,
        public readonly mixed $body = null,
        public readonly array $headers = []
    ) {
    }

    public static function success(mixed $body, int $statusCode = 200): self
    {
        return new self($statusCode, $body);
    }

    public static function noContent(): self
    {
        return new self(204);
    }

    public static function error(
        string $code,
        string $message,
        int $statusCode,
        array $headers = []
    ): self {
        return new self(
            $statusCode,
            ['error' => ['code' => $code, 'message' => $message]],
            $headers
        );
    }

    /**
     * @throws JsonException
     */
    public function encode(): string
    {
        if ($this->statusCode === 204) {
            return '';
        }

        return json_encode($this->body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @throws JsonException
     */
    public function emit(): void
    {
        http_response_code($this->statusCode);

        if ($this->statusCode === 204) {
            return;
        }

        header('Content-Type: application/json; charset=utf-8');
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }

        echo $this->encode();
    }
}
