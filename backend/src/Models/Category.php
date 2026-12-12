<?php

declare(strict_types=1);

namespace PocketPetals\Backend\Models;

use UnexpectedValueException;

final class Category
{
    /**
     * @param array<string, mixed> $attributes
     */
    private function __construct(
        private readonly ?string $categoryId,
        private readonly string $categoryName,
        private readonly array $attributes
    ) {
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function fromArray(array $attributes): self
    {
        if (
            !isset($attributes['id'], $attributes['name'])
            || !is_string($attributes['id'])
            || trim($attributes['id']) === ''
            || !is_string($attributes['name'])
            || trim($attributes['name']) === ''
        ) {
            throw new UnexpectedValueException(
                'A category must include a non-empty string id and name.'
            );
        }

        if (
            array_key_exists('description', $attributes)
            && $attributes['description'] !== null
            && !is_string($attributes['description'])
        ) {
            throw new UnexpectedValueException(
                'A category description must be a string or null.'
            );
        }

        return new self(
            $attributes['id'],
            $attributes['name'],
            $attributes
        );
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function fromAdminInput(array $attributes): self
    {
        if (
            !isset($attributes['name'])
            || !is_string($attributes['name'])
            || trim($attributes['name']) === ''
        ) {
            throw new UnexpectedValueException(
                'A category name must be a non-empty string.'
            );
        }

        if (
            array_key_exists('description', $attributes)
            && $attributes['description'] !== null
            && !is_string($attributes['description'])
        ) {
            throw new UnexpectedValueException(
                'A category description must be a string or null.'
            );
        }

        $normalized = [
            'name' => trim($attributes['name']),
            'description' => $attributes['description'] ?? '',
        ];

        return new self(null, $normalized['name'], $normalized);
    }

    public function id(): ?string
    {
        return $this->categoryId;
    }

    public function name(): string
    {
        return $this->categoryName;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->attributes;
    }
}
