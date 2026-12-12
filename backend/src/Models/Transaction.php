<?php

declare(strict_types=1);

namespace PocketPetals\Backend\Models;

use UnexpectedValueException;

final class Transaction
{
    public const VALID_STATUSES = [
        'menunggu_wa',
        'pending',
        'diproses',
        'selesai',
        'dibatalkan',
    ];

    private const REQUIRED_STRING_FIELDS = [
        'order_code',
        'product_name',
        'product_size',
        'customer_name',
        'recipient_name',
        'order_date',
        'delivery_method',
        'bouquet_color',
        'flower_color',
        'status',
    ];

    /**
     * @param array<string, mixed> $attributes
     */
    private function __construct(private readonly array $attributes)
    {
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function fromArray(array $attributes): self
    {
        foreach (self::REQUIRED_STRING_FIELDS as $field) {
            if (
                !isset($attributes[$field])
                || !is_string($attributes[$field])
                || trim($attributes[$field]) === ''
            ) {
                throw new UnexpectedValueException(
                    sprintf('Transaction field "%s" must be a non-empty string.', $field)
                );
            }
        }

        if (
            !in_array($attributes['delivery_method'], ['pickup', 'delivery'], true)
            || !in_array($attributes['status'], self::VALID_STATUSES, true)
        ) {
            throw new UnexpectedValueException(
                'The transaction delivery method or status is invalid.'
            );
        }

        if (
            !isset($attributes['price'])
            || (!is_int($attributes['price']) && !is_float($attributes['price']))
            || !is_finite((float) $attributes['price'])
            || $attributes['price'] < 0
        ) {
            throw new UnexpectedValueException(
                'The transaction price must be a non-negative number.'
            );
        }

        if (
            array_key_exists('id', $attributes)
            && (
                (!is_string($attributes['id']) && !is_int($attributes['id']))
                || (is_string($attributes['id']) && trim($attributes['id']) === '')
                || (is_int($attributes['id']) && $attributes['id'] < 1)
            )
        ) {
            throw new UnexpectedValueException('The transaction id is invalid.');
        }

        if (
            array_key_exists('user_id', $attributes)
            && $attributes['user_id'] !== null
            && !is_string($attributes['user_id'])
        ) {
            throw new UnexpectedValueException('The transaction user id is invalid.');
        }

        if (
            array_key_exists('card_message', $attributes)
            && $attributes['card_message'] !== null
            && !is_string($attributes['card_message'])
        ) {
            throw new UnexpectedValueException('The transaction card message is invalid.');
        }

        return new self($attributes);
    }

    public function id(): ?string
    {
        return isset($this->attributes['id'])
            ? (string) $this->attributes['id']
            : null;
    }

    public function orderCode(): string
    {
        return $this->attributes['order_code'];
    }

    public function status(): string
    {
        return $this->attributes['status'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->attributes;
    }
}
