<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Exception\InvalidArgumentException;

/**
 * A header Bring adds to every callback it sends to your webhook URL —
 * the documented way to authenticate Bring's requests, e.g.
 * `new WebhookHeader('x-api-key', $secret)`.
 *
 * Bring never returns the value: in responses only {@see $key} is set.
 */
final class WebhookHeader
{
    public function __construct(
        public readonly string $key,
        public readonly ?string $value = null,
    ) {
        if (trim($key) === '') {
            throw new InvalidArgumentException('WebhookHeader: key must not be empty.');
        }
    }

    /** @return array{key: string, value?: string} */
    public function toArray(): array
    {
        $a = ['key' => $this->key];
        if ($this->value !== null) {
            $a['value'] = $this->value;
        }

        return $a;
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): ?self
    {
        $key = $a['key'] ?? null;
        if (!is_string($key) || trim($key) === '') {
            return null;
        }
        $value = $a['value'] ?? null;

        return new self($key, is_string($value) ? $value : null);
    }
}
