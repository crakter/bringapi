<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

/**
 * Paging links of the Address and Postal Code APIs' list responses
 * (`navigation`). Links are absolute URLs; any may be null.
 */
final class Navigation
{
    public function __construct(
        public readonly ?int $totalHits,
        public readonly ?string $self,
        public readonly ?string $next,
        public readonly ?string $prev,
        public readonly ?string $first,
        public readonly ?string $last,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            totalHits: Field::int($a, 'total_hits'),
            self: Field::string($a, 'self'),
            next: Field::string($a, 'next'),
            prev: Field::string($a, 'prev'),
            first: Field::string($a, 'first'),
            last: Field::string($a, 'last'),
        );
    }

    /**
     * The `navigation` object of a decoded response, or null when absent.
     *
     * @param array<mixed, mixed> $decoded
     */
    public static function from(array $decoded): ?self
    {
        $nav = Field::object($decoded, 'navigation');

        return $nav === null ? null : self::fromArray($nav);
    }

    public function hasNext(): bool
    {
        return $this->next !== null && $this->next !== '';
    }
}
