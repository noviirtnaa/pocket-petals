<?php

declare(strict_types=1);

namespace PocketPetals\Backend\Models;

use UnexpectedValueException;

final class Product
{
    private const PRICE_FIELDS = [
        'mini_min',
        'mini_max',
        'medium_min',
        'medium_max',
        'jumbo_min',
        'jumbo_max',
    ];

    /**
     * @param array<string, mixed> $attributes
     */
    private function __construct(
        private readonly ?string $productId,
        private readonly string $productName,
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
            || !is_string($attributes['name'])
            || trim($attributes['id']) === ''
            || trim($attributes['name']) === ''
        ) {
            throw new UnexpectedValueException(
                'A product must include a non-empty string id and name.'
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
        foreach (['category_id', 'name', 'flower_type'] as $field) {
            if (
                !isset($attributes[$field])
                || !is_string($attributes[$field])
                || trim($attributes[$field]) === ''
            ) {
                throw new UnexpectedValueException(
                    sprintf('Product field "%s" must be a non-empty string.', $field)
                );
            }
        }

        foreach (['description', 'image_url'] as $field) {
            if (
                array_key_exists($field, $attributes)
                && $attributes[$field] !== null
                && !is_string($attributes[$field])
            ) {
                throw new UnexpectedValueException(
                    sprintf('Product field "%s" must be a string or null.', $field)
                );
            }
        }

        foreach (self::PRICE_FIELDS as $field) {
            if (
                !isset($attributes[$field])
                || (!is_int($attributes[$field]) && !is_float($attributes[$field]))
                || !is_finite((float) $attributes[$field])
                || $attributes[$field] < 0
            ) {
                throw new UnexpectedValueException(
                    sprintf('Product price "%s" must be a non-negative number.', $field)
                );
            }
        }

        foreach ([
            ['mini_min', 'mini_max'],
            ['medium_min', 'medium_max'],
            ['jumbo_min', 'jumbo_max'],
        ] as [$minimum, $maximum]) {
            if ($attributes[$minimum] > $attributes[$maximum]) {
                throw new UnexpectedValueException(
                    'Product minimum prices cannot exceed maximum prices.'
                );
            }
        }

        $normalized = [
            'category_id' => trim($attributes['category_id']),
            'name' => trim($attributes['name']),
            'flower_type' => trim($attributes['flower_type']),
            'description' => $attributes['description'] ?? '',
            'image_url' => $attributes['image_url'] ?? null,
        ];

        foreach (self::PRICE_FIELDS as $field) {
            $normalized[$field] = $attributes[$field];
        }

        return new self(null, $normalized['name'], $normalized);
    }

    public function id(): ?string
    {
        return $this->productId;
    }

    public function name(): string
    {
        return $this->productName;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->attributes;
    }
}
