<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

/**
 * `AddressValidationResult` of GET /api/{country-code}/validation.
 *
 * A valid address comes with its {@see $match}; otherwise {@see $reasons}
 * says what is wrong and {@see $suggestions} holds close matches, if any.
 */
final class AddressValidationResult
{
    /**
     * @param list<AddressValidationReason> $reasons
     * @param list<AddressDetails>          $suggestions
     * @param array<mixed, mixed>           $raw
     */
    public function __construct(
        public readonly bool $valid,
        public readonly ?AddressDetails $match,
        public readonly array $reasons,
        public readonly array $suggestions,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $match = Field::object($decoded, 'match');

        return new self(
            valid: Field::bool($decoded, 'valid') ?? false,
            match: $match === null ? null : AddressDetails::fromArray($match),
            reasons: array_map(AddressValidationReason::fromArray(...), Field::objects($decoded, 'reasons')),
            suggestions: AddressDetails::listFrom($decoded, 'suggestions'),
            raw: $decoded,
        );
    }

    /**
     * The reason codes, e.g. ["STREET_NAME_DOES_NOT_EXIST"].
     *
     * @return list<string>
     */
    public function reasonCodes(): array
    {
        $codes = [];
        foreach ($this->reasons as $reason) {
            if ($reason->code !== null) {
                $codes[] = $reason->code;
            }
        }

        return $codes;
    }
}
